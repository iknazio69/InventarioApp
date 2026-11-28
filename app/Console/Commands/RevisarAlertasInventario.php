<?php

namespace App\Console\Commands;

use App\Models\Lote;
use App\Models\OrdenCompra;
use App\Services\Avisos;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RevisarAlertasInventario extends Command
{
    protected $signature = 'inventario:revisar-alertas';

    protected $description = 'Avisa de lotes por vencer, lotes vencidos y órdenes enviadas que no se han recibido';

    public function handle(): int
    {
        $hoy = Carbon::today();
        $limite = $hoy->copy()->addDays(30);
        $avisos = 0;

        $conStock = fn () => Lote::with('producto')->where('cantidad', '>', 0)->whereNotNull('fecha_vencimiento');

        // Lotes vencidos con stock
        foreach ($conStock()->where('fecha_vencimiento', '<', $hoy)->get() as $lote) {
            $vence = Carbon::parse($lote->fecha_vencimiento);

            $avisos += Avisos::enviar([
                'clave' => 'lote_vencido:' . $lote->id,
                'titulo' => 'Lote vencido con stock',
                'mensaje' => $lote->producto->nombre . ' · lote ' . ($lote->numero_lote ?? '#' . $lote->id)
                    . ' · ' . $lote->cantidad . ' unidades vencieron el ' . $vence->format('d-m-Y') . '.',
                'url' => route('lotes.index', ['buscar' => $lote->numero_lote ?: $lote->producto->nombre], false),
                'icono' => 'bi-x-octagon',
                'color' => '#DC2626',
            ], ['admin', 'bodega', 'auditor']) ? 1 : 0;
        }

        // Lotes por vencer en los próximos 30 días
        foreach ($conStock()->whereBetween('fecha_vencimiento', [$hoy, $limite])->get() as $lote) {
            $vence = Carbon::parse($lote->fecha_vencimiento);
            $dias = (int) $hoy->diffInDays($vence);

            $avisos += Avisos::enviar([
                'clave' => 'lote_por_vencer:' . $lote->id,
                'titulo' => 'Lote por vencer',
                'mensaje' => $lote->producto->nombre . ' · lote ' . ($lote->numero_lote ?? '#' . $lote->id)
                    . ' · vence el ' . $vence->format('d-m-Y') . ' (en ' . $dias . ' ' . ($dias == 1 ? 'día' : 'días') . ').',
                'url' => route('lotes.index', ['buscar' => $lote->numero_lote ?: $lote->producto->nombre], false),
                'icono' => 'bi-clock',
                'color' => $dias <= 7 ? '#DC2626' : '#D97706',
            ], ['admin', 'bodega']) ? 1 : 0;
        }

        // Órdenes enviadas hace más de 15 días sin recepción
        $atrasadas = OrdenCompra::with('proveedor')
            ->where('estado', 'enviada')
            ->where('tipo', 'normal')
            ->where('fecha', '<', $hoy->copy()->subDays(15))
            ->get();

        foreach ($atrasadas as $orden) {
            $dias = (int) Carbon::parse($orden->fecha)->diffInDays($hoy);

            $avisos += Avisos::enviar([
                'clave' => 'oc_sin_recibir:' . $orden->id,
                'titulo' => 'Orden sin recibir',
                'mensaje' => $orden->codigo . ' · ' . ($orden->proveedor->nombre ?? 'Sin proveedor')
                    . ' fue enviada hace ' . $dias . ' días y aún no se recibe.',
                'url' => route('ordenes-compra.show', $orden, false),
                'icono' => 'bi-truck',
                'color' => '#B45309',
            ], ['admin', 'comprador']) ? 1 : 0;
        }

        $this->info("Revisión terminada. Avisos nuevos generados: {$avisos}.");

        return self::SUCCESS;
    }
}