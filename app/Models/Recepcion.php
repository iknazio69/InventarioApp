<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Recepcion extends Model
{
    use HasFactory, Auditable;

    protected $table = 'recepciones';

    protected $fillable = ['numero_lote', 'proveedor_id', 'user_id', 'fecha_ingreso'];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class);
    }

    // Estado del lote completo, según los productos que contiene
    public function getEstadoAttribute(): string
    {
        $estados = $this->lotes->map(fn ($lote) => $lote->estado);

        if ($estados->isEmpty() || $estados->every(fn ($e) => $e === 'agotado')) {
            return 'agotado';
        }
        if ($estados->contains('vencido')) {
            return 'vencido';
        }
        if ($estados->contains('por_vencer')) {
            return 'por_vencer';
        }

        return 'vigente';
    }

    // Fecha de vencimiento más próxima entre los productos que aún tienen stock
    public function getProximoVencimientoAttribute()
    {
        $conStock = $this->lotes->where('cantidad', '>', 0);

        return ($conStock->isNotEmpty() ? $conStock : $this->lotes)->min('fecha_vencimiento');
    }
}