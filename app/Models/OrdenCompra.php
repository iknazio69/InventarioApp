<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdenCompra extends Model
{
    use HasFactory, Auditable;

    public const ESTADOS = [
        'borrador'    => ['texto' => 'Borrador',    'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-file-earmark'],
        'en_revision' => ['texto' => 'En revisión', 'color' => '#2563EB', 'bg' => '#DBEAFE', 'icono' => 'bi-hourglass-split'],
        'aprobada'    => ['texto' => 'Aprobada',    'color' => '#16A34A', 'bg' => '#DCFCE7', 'icono' => 'bi-check-circle'],
        'rechazada'   => ['texto' => 'Rechazada',   'color' => '#DC2626', 'bg' => '#FEE2E2', 'icono' => 'bi-x-circle'],
        'enviada'     => ['texto' => 'Enviada',     'color' => '#B45309', 'bg' => '#FEF3C7', 'icono' => 'bi-send'],
        'recibida'    => ['texto' => 'Recibida',    'color' => '#0F766E', 'bg' => '#CCFBF1', 'icono' => 'bi-box-seam'],
    ];

    public const MOTIVOS_MANUALES = [
        'compra_urgente' => 'Compra urgente',
        'donacion'       => 'Donación',
        'muestra'        => 'Muestra',
        'traslado'       => 'Traslado',
        'otro'           => 'Otro',
    ];

    protected $table = 'ordenes_compra';

    protected $fillable = [
        'proveedor_id', 'user_id', 'estado', 'tipo', 'fecha', 'notas',
        'motivo_rechazo', 'revisada_por', 'revisada_at', 'enviada_revision_at',
        'motivo_manual', 'documento_respaldo', 'observacion_recepcion', 'recibida_por', 'recibida_at',
    ];

    protected function casts(): array
    {
        return [
            'revisada_at' => 'datetime',
            'enviada_revision_at' => 'datetime',
            'recibida_at' => 'datetime',
        ];
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function items()
    {
        return $this->hasMany(OrdenCompraItem::class, 'orden_compra_id');
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class, 'orden_compra_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function revisor()
    {
        return $this->belongsTo(User::class, 'revisada_por');
    }

    public function receptor()
    {
        return $this->belongsTo(User::class, 'recibida_por');
    }

    // Solo se edita mientras no esté en revisión ni aprobada
    public function puedeEditarse(): bool
    {
        return in_array($this->estado, ['borrador', 'rechazada']);
    }

    public function esManual(): bool
    {
        return $this->tipo === 'manual';
    }

    // Solo una orden normal ya enviada se recibe registrando lotes
    public function puedeRecibirse(): bool
    {
        return $this->tipo === 'normal' && $this->estado === 'enviada';
    }

    public function getCodigoAttribute(): string
    {
        return 'OC-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    public function getTotalAttribute()
    {
        return $this->items->sum(fn ($item) => ($item->precio_unitario ?? 0) * $item->cantidad);
    }

    public function getOrigenAttribute(): string
    {
        return $this->esManual()
            ? (self::MOTIVOS_MANUALES[$this->motivo_manual] ?? 'Manual')
            : ($this->proveedor->nombre ?? 'Sin proveedor');
    }

    // Estado del conjunto de lotes de la orden
    public function getEstadoLotesAttribute(): string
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

    // Vencimiento más próximo entre los lotes que aún tienen stock
    public function getProximoVencimientoAttribute()
    {
        return $this->lotes
            ->where('cantidad', '>', 0)
            ->whereNotNull('fecha_vencimiento')
            ->min('fecha_vencimiento');
    }
}