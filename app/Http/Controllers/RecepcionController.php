<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;
use App\Services\RegistroDeLotes;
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
        $pendiente = $item->pendiente;
        $vence = (bool) ($item->producto->requiere_vencimiento ?? true);

        $request->validate([
            'cantidad' => 'required|integer|min:1',
            'numero_lote' => ['required', 'string', 'max:255',
                Rule::unique('lotes', 'numero_lote')->where('producto_id', $item->producto_id)],
            'fecha_vencimiento' => [$vence ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
            // Si lo recibido es distinto de lo pendiente, hay que explicarlo
            'observacion' => [(int) $request->cantidad !== $pendiente ? 'required' : 'nullable', 'string', 'max:500'],
        ], [
            'numero_lote.unique' => 'Ya existe un lote con ese número para este producto.',
            'fecha_vencimiento.required' => 'Este producto vence: indica la fecha de vencimiento.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a hoy.',
            'observacion.required' => "La cantidad recibida es distinta de la pendiente ({$pendiente}): indica el motivo en la observación.",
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

        $ordenes_compra->load('items.lotes');

        if ($ordenes_compra->items->sum(fn ($i) => $i->lotes->count()) === 0) {
            return back()->with('error', 'Registra al menos un lote antes de finalizar la recepción.');
        }

        $hayPendientes = $ordenes_compra->items->contains(fn ($i) => $i->pendiente > 0);

        $request->validate([
            'observacion_recepcion' => [$hayPendientes ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
        ], [
            'observacion_recepcion.required' => 'Hay productos que no se recibieron completos: explica qué pasó con lo pendiente.',
            'observacion_recepcion.min' => 'La observación debe tener al menos 5 caracteres.',
        ]);

        $ordenes_compra->update([
            'estado' => 'recibida',
            'recibida_por' => auth()->id(),
            'recibida_at' => now(),
            'observacion_recepcion' => $request->observacion_recepcion,
        ]);

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Recepción finalizada. La orden quedó como recibida.');
    }

    private function noRecibible(OrdenCompra $orden)
    {
        return redirect()->route('ordenes-compra.show', $orden)
            ->with('error', 'Solo se pueden recibir órdenes normales que ya fueron enviadas.');
    }
}