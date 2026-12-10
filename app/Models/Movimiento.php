<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    use HasFactory, Auditable;

    protected $fillable = ['producto_id', 'lote_id', 'orden_compra_id', 'solicitud_id', 'user_id', 'tipo', 'cantidad', 'motivo'];

    protected static function booted(): void
    {
        // Todo movimiento con lote queda ligado a la orden de compra de ese lote
        static::creating(function (Movimiento $movimiento) {
            if ($movimiento->lote_id && ! $movimiento->orden_compra_id) {
                $movimiento->orden_compra_id = Lote::whereKey($movimiento->lote_id)->value('orden_compra_id');
            }
        });
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote()
    {
        return $this->belongsTo(Lote::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ordenCompra()
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }
}