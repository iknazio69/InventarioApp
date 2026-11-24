<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdenCompraItem extends Model
{
    use HasFactory;

    protected $table = 'ordenes_compra_items';

    protected $fillable = ['orden_compra_id', 'producto_id', 'cantidad', 'precio_unitario'];

    public function ordenCompra()
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class, 'orden_compra_item_id');
    }

    // Lo que ha entrado de este producto (no baja con las salidas)
    public function getRecibidoAttribute(): int
    {
        return (int) $this->lotes->sum('cantidad_inicial');
    }

    public function getPendienteAttribute(): int
    {
        return max((int) $this->cantidad - $this->recibido, 0);
    }
}