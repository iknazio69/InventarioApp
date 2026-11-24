<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    use HasFactory, Auditable;

    public const ESTADOS = [
        'vigente'    => ['texto' => 'Vigente',    'color' => '#16A34A'],
        'por_vencer' => ['texto' => 'Por vencer', 'color' => '#D97706'],
        'vencido'    => ['texto' => 'Vencido',    'color' => '#DC2626'],
        'agotado'    => ['texto' => 'Agotado',    'color' => '#64748B'],
    ];

    // Su creación ya queda en la orden y en la entrada de Movimientos: aquí solo cambios y eliminaciones
    protected array $auditoriaEventos = ['modificado', 'eliminado'];

    protected $fillable = [
        'orden_compra_id', 'orden_compra_item_id', 'producto_id', 'numero_lote',
        'cantidad', 'cantidad_inicial', 'fecha_vencimiento', 'fecha_ingreso', 'observacion',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function ordenCompra()
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    public function item()
    {
        return $this->belongsTo(OrdenCompraItem::class, 'orden_compra_item_id');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class);
    }

    public function getEstadoAttribute(): string
    {
        if ($this->cantidad <= 0) {
            return 'agotado';
        }

        // Productos que no vencen
        if (! $this->fecha_vencimiento) {
            return 'vigente';
        }

        $vence = Carbon::parse($this->fecha_vencimiento);

        if ($vence->lt(Carbon::today())) {
            return 'vencido';
        }
        if ($vence->lte(Carbon::today()->addDays(30))) {
            return 'por_vencer';
        }

        return 'vigente';
    }
}