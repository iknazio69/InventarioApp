<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Bitacora extends Model
{
    public const EVENTOS = [
        'login'         => ['texto' => 'Inicio de sesión', 'color' => '#16A34A', 'bg' => '#DCFCE7', 'icono' => 'bi-box-arrow-in-right'],
        'logout'        => ['texto' => 'Cierre de sesión', 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-box-arrow-right'],
        'login_fallido' => ['texto' => 'Intento fallido', 'color' => '#DC2626', 'bg' => '#FEE2E2', 'icono' => 'bi-shield-exclamation'],
        'bloqueo'       => ['texto' => 'Bloqueo temporal', 'color' => '#B45309', 'bg' => '#FEF3C7', 'icono' => 'bi-lock'],
        'creado'        => ['texto' => 'Creó', 'color' => '#16A34A', 'bg' => '#DCFCE7', 'icono' => 'bi-plus-circle'],
        'modificado'    => ['texto' => 'Modificó', 'color' => '#2563EB', 'bg' => '#DBEAFE', 'icono' => 'bi-pencil'],
        'eliminado'     => ['texto' => 'Eliminó', 'color' => '#DC2626', 'bg' => '#FEE2E2', 'icono' => 'bi-trash'],
    ];

    public const EVENTOS_ACCESO = ['login', 'logout', 'login_fallido', 'bloqueo'];
    public const EVENTOS_CAMBIO = ['creado', 'modificado', 'eliminado'];

    public const MODULOS = [
        \App\Models\Producto::class    => ['Productos', 'el producto'],
        \App\Models\Categoria::class   => ['Categorías', 'la categoría'],
        \App\Models\Recepcion::class  => ['Lotes', 'el lote'],
        \App\Models\Lote::class        => ['Lotes', 'el stock del lote'],
        \App\Models\Movimiento::class  => ['Movimientos', 'el movimiento'],
        \App\Models\Proveedor::class   => ['Proveedores', 'el proveedor'],
        \App\Models\OrdenCompra::class => ['Órdenes de compra', 'la orden de compra'],
        \App\Models\User::class        => ['Usuarios', 'el usuario'],
        \App\Models\Solicitud::class   => ['Solicitudes', 'la solicitud'],
    ];

    protected $table = 'bitacora';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'usuario_nombre',
        'usuario_rol',
        'evento',
        'modulo',
        'entidad_tipo',
        'entidad_id',
        'descripcion',
        'antes',
        'despues',
        'correo',
        'navegador',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'antes' => 'array',
            'despues' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Desde la aplicación, la bitácora no se puede modificar ni borrar
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function registrar(string $evento, string $descripcion, array $extra = []): void
    {
        try {
            $usuario = auth()->user();

            static::create(array_merge([
                'user_id' => $usuario?->id,
                'usuario_nombre' => $usuario?->name,
                'usuario_rol' => $usuario?->getRoleNames()->first(),
                'correo' => $usuario?->email,
                'evento' => $evento,
                'descripcion' => Str::limit($descripcion, 480),
                'navegador' => Str::limit((string) request()->userAgent(), 250, ''),
                'created_at' => now(),
            ], $extra));

        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function getDispositivoAttribute(): string
    {
        $ua = (string) $this->navegador;

        if ($ua === '') {
            return '-';
        }

        $navegador = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Otro',
        };

        $sistema = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Otro',
        };

        return $navegador . ' · ' . $sistema;
    }
}