<?php

namespace App\Rules;

use App\Models\Lote;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NumeroDeLoteDisponible implements ValidationRule
{
    public function __construct(private ?int $ordenId = null, private ?int $productoId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $numero = trim((string) $value);

        // 1. El número no puede pertenecer a otra orden de compra
        $enOtraOrden = Lote::with('ordenCompra')
            ->where('numero_lote', $numero)
            ->when($this->ordenId, fn ($q) => $q->where('orden_compra_id', '<>', $this->ordenId))
            ->first();

        if ($enOtraOrden) {
            $fail('El N° de lote «' . $numero . '» ya está registrado en la orden '
                . ($enOtraOrden->ordenCompra?->codigo ?? 'otra orden')
                . '. Un número de lote pertenece a una sola orden de compra.');

            return;
        }

        // 2. Dentro de la misma orden no se repite para un mismo producto
        if ($this->ordenId && $this->productoId
            && Lote::where('numero_lote', $numero)
                ->where('orden_compra_id', $this->ordenId)
                ->where('producto_id', $this->productoId)
                ->exists()) {
            $fail('Ya registraste el N° de lote «' . $numero . '» para este producto en esta orden.');
        }
    }
}