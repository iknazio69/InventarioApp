<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\User;
use App\Notifications\AvisoDelSistema;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

class Avisos
{
    /**
     * Avisa a los usuarios de ciertos roles y/o a usuarios puntuales.
     * Si trae "clave", no se repite mientras exista un aviso con esa misma clave.
     * Devuelve a cuántos usuarios se avisó. Un fallo aquí nunca debe romper la operación del usuario.
     */
    public static function enviar(array $datos, array $roles = [], $usuarios = null, ?int $excepto = null): int
    {
        try {
            $destinatarios = collect();

            if ($roles) {
                $destinatarios = $destinatarios->merge(User::role($roles)->get());
            }

            if ($usuarios) {
                $destinatarios = $destinatarios->merge(
                    collect($usuarios instanceof User ? [$usuarios] : $usuarios)->filter()
                );
            }

            $destinatarios = $destinatarios
                ->unique('id')
                ->reject(fn ($u) => $excepto !== null && (int) $u->id === $excepto)
                ->values();

            if ($destinatarios->isEmpty()) {
                return 0;
            }

            if (! empty($datos['clave'])
                && DatabaseNotification::where('data', 'like', '%"clave":"' . $datos['clave'] . '"%')->exists()) {
                return 0;
            }

            Notification::send($destinatarios, new AvisoDelSistema($datos));

            return $destinatarios->count();
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }

    // Avisa cuando un producto cruza el mínimo hacia abajo o se agota
    public static function stockBajo(Producto $producto, int $antes, int $despues): int
    {
        $minimo = (int) $producto->stock_minimo;

        if ($minimo <= 0 || ! $producto->activo) {
            return 0;
        }

        $cruzaMinimo = $antes >= $minimo && $despues < $minimo;
        $seAgota = $antes > 0 && $despues <= 0;

        if (! $cruzaMinimo && ! $seAgota) {
            return 0;
        }

        $sinStock = $despues <= 0;

        return self::enviar([
            'titulo' => $sinStock ? 'Producto sin stock' : 'Producto bajo el stock mínimo',
            'mensaje' => $producto->nombre . ': ' . ($sinStock ? 'se agotó' : "quedan {$despues}") . " (mínimo {$minimo}).",
            'url' => route('productos.index', ['buscar' => $producto->nombre], false),
            'icono' => $sinStock ? 'bi-x-octagon' : 'bi-exclamation-triangle',
            'color' => $sinStock ? '#DC2626' : '#D97706',
        ], ['admin', 'comprador', 'bodega']);
    }
}