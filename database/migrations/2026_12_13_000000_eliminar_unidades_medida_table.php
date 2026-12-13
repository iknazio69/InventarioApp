<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Quitar las claves foráneas que apuntan a unidades_medida
        $fks = DB::select("
            SELECT TABLE_NAME AS tabla, CONSTRAINT_NAME AS restriccion
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND REFERENCED_TABLE_NAME = 'unidades_medida'
        ");

        foreach ($fks as $fk) {
            DB::statement("ALTER TABLE `{$fk->tabla}` DROP FOREIGN KEY `{$fk->restriccion}`");
        }

        // 2. Quitar la columna antigua
        if (Schema::hasColumn('productos', 'unidad_medida_id')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropColumn('unidad_medida_id');
            });
        }

        // 3. Asegurar la unidad como texto
        if (! Schema::hasColumn('productos', 'unidad_medida')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->string('unidad_medida', 50)->default('unidad');
            });
        }

        // 4. Borrar la tabla
        Schema::dropIfExists('unidades_medida');
    }

    public function down(): void
    {
        Schema::create('unidades_medida', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('abreviatura')->nullable();
            $table->timestamps();
        });
    }
};