<?php

namespace App\Models\Concerns;

use App\Models\Bitacora;
use Illuminate\Support\Arr;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($modelo) => $modelo->registrarEnBitacora('creado'));
        static::updated(fn ($modelo) => $modelo->registrarEnBitacora('modificado'));
        static::deleted(fn ($modelo) => $modelo->registrarEnBitacora('eliminado'));
    }

    public function registrarEnBitacora(string $evento): void
    {
        $permitidos = property_exists($this, 'auditoriaEventos')
            ? $this->auditoriaEventos
            : ['creado', 'modificado', 'eliminado'];

        if (! in_array($evento, $permitidos)) {
            return;
        }

        $ignorados = ['created_at', 'updated_at', 'remember_token'];
        $antes = null;
        $despues = null;
        $cambios = [];

        if ($evento === 'creado') {
            $despues = Arr::except($this->getAttributes(), $ignorados);
        } elseif ($evento === 'modificado') {
            $cambios = Arr::except($this->getChanges(), $ignorados);

            if (empty($cambios)) {
                return;
            }

            $antes = Arr::only($this->getOriginal(), array_keys($cambios));
            $despues = $cambios;
        } else {
            $antes = Arr::except($this->getAttributes(), $ignorados);
        }

        // Las contraseñas nunca se guardan en la bitácora
        if (is_array($antes) && array_key_exists('password', $antes)) {
            $antes['password'] = '••••••';
        }
        if (is_array($despues) && array_key_exists('password', $despues)) {
            $despues['password'] = '••••••';
        }

        [$modulo, $objeto] = Bitacora::MODULOS[static::class] ?? [class_basename($this), 'el registro'];

        $accion = ['creado' => 'creó', 'modificado' => 'modificó', 'eliminado' => 'eliminó'][$evento];

        if ($evento === 'modificado' && array_key_exists('activo', $cambios)) {
            $accion = $cambios['activo'] ? 'reactivó' : 'desactivó';
        }

        Bitacora::registrar($evento, "{$accion} {$objeto} «{$this->etiquetaAuditoria()}»", [
            'modulo' => $modulo,
            'entidad_tipo' => static::class,
            'entidad_id' => $this->getKey(),
            'antes' => $antes,
            'despues' => $despues,
        ]);
    }

    protected function etiquetaAuditoria(): string
    {
        return match (true) {
            $this instanceof \App\Models\User => $this->name . ' (' . $this->email . ')',
            $this instanceof \App\Models\Movimiento => 'MOV-' . str_pad($this->id, 5, '0', STR_PAD_LEFT)
                . ' (' . $this->tipo . ' de ' . $this->cantidad . ' · ' . ($this->producto->nombre ?? '-') . ')',
            $this instanceof \App\Models\OrdenCompra => $this->codigo,
            $this instanceof \App\Models\Solicitud => $this->codigo,
            $this instanceof \App\Models\Recepcion => $this->numero_lote ?? '#' . $this->id,
            $this instanceof \App\Models\Lote => ($this->producto->nombre ?? 'producto') . ' · lote ' . ($this->numero_lote ?? '#' . $this->id),
            default => $this->nombre ?? '#' . $this->getKey(),
        };
    }
}