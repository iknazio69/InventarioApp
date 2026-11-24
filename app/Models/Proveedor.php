<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Proveedor extends Model
{
    use HasFactory, Auditable;

    protected $table = 'proveedores';

    protected $fillable = ['nombre', 'rut', 'telefono', 'email', 'direccion'];

    public function ordenesCompra()
    {
        return $this->hasMany(OrdenCompra::class);
    }
}