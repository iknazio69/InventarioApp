<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraItem;

class RegistroDeLotes
{
    /**
     * Crea el lote y su movimiento de entrada. El stock del producto es la suma de sus lotes,
     * así que crear el lote ya lo incrementa. Llamar siempre dentro de DB::transaction.
     */
    public function registrar(OrdenCompra $orden, OrdenCompraItem $item, array $datos): Lote
    {
        $lote = Lote::create([
            'orden_compra_id' => $orden->id,
            'orden_compra_item_id' => $item->id,
            'producto_id' => $item->producto_id,
            'numero_lote' => $datos['numero_lote'],
            'cantidad' => $datos['cantidad'],
            'cantidad_inicial' => $datos['cantidad'],
            'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
            'fecha_ingreso' => now()->toDateString(),
            'observacion' => $datos['observacion'] ?? null,
        ]);

        Movimiento::create([
            'producto_id' => $lote->producto_id,
            'lote_id' => $lote->id,
            'orden_compra_id' => $orden->id,
            'user_id' => auth()->id(),
            'tipo' => 'entrada',
            'cantidad' => $lote->cantidad,
            'motivo' => $datos['motivo'] ?? ('Recepción de ' . $orden->codigo),
        ]);

        return $lote;
    }
}