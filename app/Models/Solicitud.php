<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Solicitud extends Model
{
    use HasFactory, Auditable;

    public const ESTADOS = [
        'pendiente' => ['texto' => 'Pendiente', 'color' => '#B45309', 'bg' => '#FEF3C7', 'icono' => 'bi-hourglass-split'],
        'atendida'  => ['texto' => 'Atendida',  'color' => '#16A34A', 'bg' => '#DCFCE7', 'icono' => 'bi-check-circle'],
        'rechazada' => ['texto' => 'Rechazada', 'color' => '#DC2626', 'bg' => '#FEE2E2', 'icono' => 'bi-x-circle'],
        'cancelada' => ['texto' => 'Cancelada', 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-slash-circle'],
    ];

    protected $table = 'solicitudes';

    protected $fillable = ['user_id', 'estado', 'origen', 'motivo', 'respuesta', 'atendida_por', 'atendida_at'];

    protected function casts(): array
    {
        return ['atendida_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function atendedor()
    {
        return $this->belongsTo(User::class, 'atendida_por');
    }

    public function items()
    {
        return $this->hasMany(SolicitudItem::class, 'solicitud_id');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'solicitud_id');
    }

    public function getCodigoAttribute(): string
    {
        return 'SOL-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    public function estaPendiente(): bool
    {
        return $this->estado === 'pendiente';
    }
}