<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudItem extends Model
{
    use HasFactory;

    protected $table = 'solicitud_items';

    protected $fillable = ['solicitud_id', 'producto_id', 'cantidad_solicitada', 'cantidad_entregada'];

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}