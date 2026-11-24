<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // No se realiza ningún cambio.
        // La columna unidad_medida ya existe como texto.
    }

    public function down(): void
    {
        // No hay nada que revertir.
    }
};