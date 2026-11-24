<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recepciones', function (Blueprint $table) {
            $table->id();
            $table->string('numero_lote')->nullable();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_ingreso');
            $table->timestamps();
        });

        Schema::table('lotes', function (Blueprint $table) {
            $table->foreignId('recepcion_id')->nullable()->after('id')->constrained('recepciones')->nullOnDelete();
        });

        // Agrupa los lotes que ya existían: mismo número + misma fecha de ingreso = un lote
        $grupos = DB::table('lotes')->whereNull('recepcion_id')->get()->groupBy(
            fn ($l) => $l->numero_lote ? $l->numero_lote . '|' . $l->fecha_ingreso : 'solo-' . $l->id
        );

        foreach ($grupos as $filas) {
            $primera = $filas->first();

            $id = DB::table('recepciones')->insertGetId([
                'numero_lote' => $primera->numero_lote,
                'fecha_ingreso' => $primera->fecha_ingreso,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('lotes')->whereIn('id', $filas->pluck('id')->all())->update(['recepcion_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->dropForeign(['recepcion_id']);
            $table->dropColumn('recepcion_id');
        });

        Schema::dropIfExists('recepciones');
    }
};