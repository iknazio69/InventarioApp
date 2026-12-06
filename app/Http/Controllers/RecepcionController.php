<?php

namespace App\Http\Controllers;

use App\Rules\NumeroDeLoteDisponible;
use Illuminate\Support\Str;
use App\Models\OrdenCompra;
use App\Services\RegistroDeLotes;
use App\Services\Avisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecepcionController extends Controller
{
    public function mostrar(OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeRecibirse()) {
            return $this->noRecibible($ordenes_compra);
        }

        $ordenes_compra->load(['proveedor', 'items.producto', 'items.lotes']);

        return view('ordenes-compra.recepcion', [
            'orden' => $ordenes_compra,
            'lotesRegistrados' => $ordenes_compra->items->sum(fn ($i) => $i->lotes->count()),
            'sinLote' => $ordenes_compra->items->filter(fn ($i) => $i->lotes->isEmpty()),
        ]);
    }

    public function guardarLote(Request $request, OrdenCompra $ordenes_compra, RegistroDeLotes $registro)
    {
        if (! $ordenes_compra->puedeRecibirse()) {
            return $this->noRecibible($ordenes_compra);
        }

        $request->validate([
            'orden_compra_item_id' => ['required',
                Rule::exists('ordenes_compra_items', 'id')->where('orden_compra_id', $ordenes_compra->id)],
        ]);

        $item = $ordenes_compra->items()->with(['producto', 'lotes'])->findOrFail($request->orden_compra_item_id);

        if (! ($item->producto->activo ?? false)) {
            return back()->withInput()->withErrors([
                'orden_compra_item_id' => 'El producto «' . ($item->producto->nombre ?? '-') . '» está desactivado. Reactívalo en Productos para poder recibirlo.',
            ]);
        }

        $request->merge(['numero_lote' => Str::upper(trim((string) $request->numero_lote))]);

        $ordenado = (int) $item->cantidad;
        $vence = (bool) ($item->producto->requiere_vencimiento ?? true);
        $total = $item->recibido + (int) $request->cantidad;
        $requiereObservacion = $request->filled('cantidad') && $total !== $ordenado;

        $mensajeObservacion = $total > $ordenado
            ? "Con este lote el total recibido ({$total}) supera lo pedido ({$ordenado}): explica el motivo."
            : "Con este lote el total recibido es {$total} de {$ordenado}: explica la diferencia (por ejemplo, si el resto llega en otro lote por vencimiento).";

        $request->validate([
            'cantidad' => 'required|integer|min:1',
            'numero_lote' => ['required', 'string', 'max:255', new NumeroDeLoteDisponible($ordenes_compra->id, $item->producto_id)],
            'fecha_vencimiento' => [$vence ? 'required' : 'nullable', 'date', 'after_or_equal:today',
                'before_or_equal:' . now()->addYears(10)->toDateString()],
            'observacion' => [$requiereObservacion ? 'required' : 'nullable', 'string', 'max:500'],
        ], [
            'fecha_vencimiento.required' => 'Este producto vence: indica la fecha de vencimiento.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a hoy.',
            'fecha_vencimiento.before_or_equal' => 'La fecha de vencimiento parece incorrecta (más de 10 años). Revisa el año.',
            'observacion.required' => $mensajeObservacion,
        ]);

        DB::transaction(function () use ($registro, $ordenes_compra, $item, $request, $vence) {
            $registro->registrar($ordenes_compra, $item, [
                'numero_lote' => $request->numero_lote,
                'cantidad' => (int) $request->cantidad,
                'fecha_vencimiento' => $vence ? $request->fecha_vencimiento : null,
                'observacion' => $request->observacion,
                'motivo' => 'Recepción de ' . $ordenes_compra->codigo . ' · lote ' . $request->numero_lote,
            ]);
        });

        return redirect()->route('ordenes-compra.recepcion', $ordenes_compra)
            ->with('success', 'Lote registrado y stock actualizado.');
    }

    public function finalizar(Request $request, OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeRecibirse()) {
            return $this->noRecibible($ordenes_compra);
        }

        if (! $ordenes_compra->lotes()->exists()) {
            return back()->with('error', 'Registra al menos un lote antes de finalizar la recepción.');
        }

        $sinLote = $ordenes_compra->items()->doesntHave('lotes')->with('producto')->get();

        $request->validate([
            'observacion_recepcion' => [$sinLote->isNotEmpty() ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
        ], [
            'observacion_recepcion.required' => 'Hay productos sin ningún lote registrado ('
                . $sinLote->pluck('producto.nombre')->implode(', ') . '): explica qué pasó con ellos.',
            'observacion_recepcion.min' => 'La observación debe tener al menos 5 caracteres.',
        ]);

        $ordenes_compra->update([
            'estado' => 'recibida',
            'recibida_por' => auth()->id(),
            'recibida_at' => now(),
            'observacion_recepcion' => $request->observacion_recepcion,
        ]);

        Avisos::enviar([
            'titulo' => 'Orden recibida',
            'mensaje' => $ordenes_compra->codigo . ' fue recibida por ' . auth()->user()->name
                . ' (' . $ordenes_compra->lotes()->count() . ' ' . ($ordenes_compra->lotes()->count() == 1 ? 'lote' : 'lotes') . ').',
            'url' => route('ordenes-compra.show', $ordenes_compra, false),
            'icono' => 'bi-box-seam',
            'color' => '#0F766E',
        ], ['admin'], $ordenes_compra->user, auth()->id());

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Recepción finalizada. La orden quedó como recibida.');
    }

    private function noRecibible(OrdenCompra $orden)
    {
        return redirect()->route('ordenes-compra.show', $orden)
            ->with('error', 'Solo se pueden recibir órdenes normales que ya fueron enviadas.');
    }
}