<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Producto extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'nombre',
        'categoria_id',
        'unidad_medida',
        'stock_minimo',
        'descripcion',
        'activo',
        'requiere_vencimiento',
    ];

    protected function casts(): array
    {
        return [
            'requiere_vencimiento' => 'boolean',
        ];
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class);
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function stockActual()
    {
        return $this->lotes()->sum('cantidad');
    }

    public function bajoStockMinimo()
    {
        return $this->stockActual() < $this->stock_minimo;
    }
}