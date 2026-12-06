<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('lotes', function (Blueprint $table) {
        $table->dropForeign(['recepcion_id']);
        $table->dropColumn('recepcion_id');
    });

    Schema::dropIfExists('recepciones');
}

public function down(): void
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
}
};
