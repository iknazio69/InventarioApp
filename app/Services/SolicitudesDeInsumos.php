<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolicitudesDeInsumos
{
    // Productos activos con el stock realmente entregable en "disponible" (lotes con stock y no vencidos)
    public function consultaDisponible()
    {
        return Producto::query()
            ->where('activo', true)
            ->withSum(['lotes as disponible' => fn ($q) => $this->soloEntregables($q)], 'cantidad');
    }

    private function soloEntregables($q)
    {
        return $q->where('cantidad', '>', 0)
            ->where(fn ($f) => $f->whereNull('fecha_vencimiento')->orWhere('fecha_vencimiento', '>=', today()));
    }

    // Lotes entregables: primero los que vencen antes, al final los que no vencen
    public function lotesEntregables(int $productoId, bool $bloquear = false)
    {
        $q = Lote::where('producto_id', $productoId);
        $this->soloEntregables($q);
        $q->orderByRaw('fecha_vencimiento IS NULL')->orderBy('fecha_vencimiento')->orderBy('id');

        if ($bloquear) {
            $q->lockForUpdate();
        }

        return $q->get();
    }

    // Reparte una cantidad entre los lotes, en el orden recibido
    public function repartir($lotes, int $cantidad): array
    {
        $reparto = [];
        $falta = $cantidad;

        foreach ($lotes as $lote) {
            if ($falta <= 0) {
                break;
            }

            $toma = min($falta, (int) $lote->cantidad);

            if ($toma > 0) {
                $reparto[] = ['lote' => $lote, 'cantidad' => $toma];
                $falta -= $toma;
            }
        }

        return ['reparto' => $reparto, 'falta' => $falta];
    }

    /** $items = [producto_id => cantidad] */
    public function crear(User $solicitante, array $items, string $motivo, string $origen = 'formulario'): Solicitud
    {
        $motivo = trim($motivo);

        if (mb_strlen($motivo) < 3 || mb_strlen($motivo) > 500) {
            throw ValidationException::withMessages(['motivo' => 'Indica para qué atención necesitas los insumos (entre 3 y 500 caracteres).']);
        }

        if (! $items) {
            throw ValidationException::withMessages(['productos' => 'Agrega al menos un insumo.']);
        }

        $productos = $this->consultaDisponible()->whereIn('id', array_keys($items))->get()->keyBy('id');

        foreach ($items as $productoId => $cantidad) {
            $p = $productos->get((int) $productoId);

            if (! $p) {
                throw ValidationException::withMessages(['productos' => 'Uno de los insumos ya no está disponible en el catálogo.']);
            }

            $disponible = (int) ($p->disponible ?? 0);

            if ((int) $cantidad < 1 || (int) $cantidad > $disponible) {
                throw ValidationException::withMessages(['productos' => "De «{$p->nombre}» solo hay {$disponible} disponibles."]);
            }
        }

        $solicitud = DB::transaction(function () use ($solicitante, $items, $motivo, $origen) {
            $s = Solicitud::create([
                'user_id' => $solicitante->id,
                'estado' => 'pendiente',
                'origen' => $origen,
                'motivo' => $motivo,
            ]);

            foreach ($items as $productoId => $cantidad) {
                $s->items()->create([
                    'producto_id' => (int) $productoId,
                    'cantidad_solicitada' => (int) $cantidad,
                ]);
            }

            return $s;
        });

        $n = count($items);

        Avisos::enviar([
            'titulo' => 'Nueva solicitud de insumos',
            'mensaje' => $solicitud->codigo . ' · ' . $solicitante->name . ' pidió ' . $n . ($n === 1 ? ' insumo' : ' insumos') . ': ' . Str::limit($motivo, 80),
            'url' => route('solicitudes.show', $solicitud, false),
            'icono' => 'bi-bag-plus',
            'color' => '#2563EB',
        ], ['bodega'], null, $solicitante->id);

        return $solicitud;
    }

    /** $entregas = [solicitud_item_id => cantidad a entregar] */
    public function atender(Solicitud $solicitud, array $entregas, ?string $observacion, User $quien): void
    {
        $avisosStock = [];

        DB::transaction(function () use ($solicitud, $entregas, $observacion, $quien, &$avisosStock) {
            $s = Solicitud::whereKey($solicitud->id)->lockForUpdate()->with(['items.producto', 'user'])->firstOrFail();

            if ($s->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue procesada.']);
            }

            $hayDiferencia = false;
            $totalEntregar = 0;

            foreach ($s->items as $item) {
                $entregar = (int) ($entregas[$item->id] ?? 0);

                if ($entregar < 0 || $entregar > $item->cantidad_solicitada) {
                    throw ValidationException::withMessages(['entregas' => "La cantidad a entregar de «{$item->producto->nombre}» debe estar entre 0 y {$item->cantidad_solicitada}."]);
                }

                if ($entregar !== (int) $item->cantidad_solicitada) {
                    $hayDiferencia = true;
                }

                $totalEntregar += $entregar;
            }

            if ($totalEntregar === 0) {
                throw ValidationException::withMessages(['entregas' => 'No hay nada que entregar. Si no se puede atender, rechaza la solicitud indicando el motivo.']);
            }

            if ($hayDiferencia && mb_strlen(trim((string) $observacion)) < 5) {
                throw ValidationException::withMessages(['observacion' => 'Entregas menos de lo pedido: explica el motivo en la observación.']);
            }

            foreach ($s->items as $item) {
                $entregar = (int) ($entregas[$item->id] ?? 0);

                if ($entregar === 0) {
                    continue;
                }

                $stockAntes = (int) $item->producto->lotes()->sum('cantidad');

                $lotes = $this->lotesEntregables($item->producto_id, true);
                ['reparto' => $reparto, 'falta' => $falta] = $this->repartir($lotes, $entregar);

                if ($falta > 0) {
                    throw ValidationException::withMessages(['entregas' => "No hay stock vigente suficiente de «{$item->producto->nombre}» (disponible: " . ($entregar - $falta) . ').']);
                }

                foreach ($reparto as $r) {
                    Movimiento::create([
                        'producto_id' => $item->producto_id,
                        'lote_id' => $r['lote']->id,
                        'solicitud_id' => $s->id,
                        'user_id' => $quien->id,
                        'tipo' => 'salida',
                        'cantidad' => $r['cantidad'],
                        'motivo' => Str::limit("Solicitud {$s->codigo} de " . ($s->user->name ?? '-') . ' · ' . $s->motivo, 250),
                    ]);

                    $r['lote']->decrement('cantidad', $r['cantidad']);
                }

                $item->update(['cantidad_entregada' => $entregar]);
                $avisosStock[] = [$item->producto, $stockAntes, $stockAntes - $entregar];
            }

            $s->update([
                'estado' => 'atendida',
                'atendida_por' => $quien->id,
                'atendida_at' => now(),
                'respuesta' => filled($observacion) ? trim($observacion) : null,
            ]);
        });

        foreach ($avisosStock as [$producto, $antes, $despues]) {
            Avisos::stockBajo($producto, $antes, $despues);
        }

        $solicitud->refresh()->load(['items', 'user']);

        $parcial = $solicitud->items->contains(fn ($i) => $i->cantidad_entregada < $i->cantidad_solicitada);

        Avisos::enviar([
            'titulo' => $parcial ? 'Solicitud atendida parcialmente' : 'Solicitud atendida',
            'mensaje' => $solicitud->codigo . ' fue atendida por ' . $quien->name
                . ($solicitud->respuesta ? ': ' . Str::limit($solicitud->respuesta, 100) : '.'),
            'url' => route('solicitudes.show', $solicitud, false),
            'icono' => 'bi-bag-check',
            'color' => '#16A34A',
        ], [], $solicitud->user, $quien->id);
    }

    public function rechazar(Solicitud $solicitud, string $motivo, User $quien): void
    {
        DB::transaction(function () use ($solicitud, $motivo, $quien) {
            $s = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            if ($s->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue procesada.']);
            }

            $s->update([
                'estado' => 'rechazada',
                'respuesta' => $motivo,
                'atendida_por' => $quien->id,
                'atendida_at' => now(),
            ]);
        });

        $solicitud->refresh()->load('user');

        Avisos::enviar([
            'titulo' => 'Solicitud rechazada',
            'mensaje' => $solicitud->codigo . ' fue rechazada por ' . $quien->name . ': ' . Str::limit($motivo, 120),
            'url' => route('solicitudes.show', $solicitud, false),
            'icono' => 'bi-bag-x',
            'color' => '#DC2626',
        ], [], $solicitud->user, $quien->id);
    }

    public function cancelar(Solicitud $solicitud, User $quien): void
    {
        DB::transaction(function () use ($solicitud, $quien) {
            $s = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            abort_unless((int) $s->user_id === (int) $quien->id, 403);

            if ($s->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'Solo se pueden cancelar solicitudes pendientes.']);
            }

            $s->update(['estado' => 'cancelada']);
        });
    }
}