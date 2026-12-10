<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estado', 20)->default('pendiente');   // pendiente, atendida, rechazada, cancelada
            $table->string('origen', 20)->default('formulario');  // formulario o chat
            $table->text('motivo');                               // para qué atención
            $table->text('respuesta')->nullable();                // observación o motivo de rechazo de bodega
            $table->foreignId('atendida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
        });

        Schema::create('solicitud_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->unsignedInteger('cantidad_solicitada');
            $table->unsignedInteger('cantidad_entregada')->default(0);
            $table->timestamps();
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->foreignId('solicitud_id')->nullable()->after('orden_compra_id')->constrained('solicitudes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['solicitud_id']);
            $table->dropColumn('solicitud_id');
        });

        Schema::dropIfExists('solicitud_items');
        Schema::dropIfExists('solicitudes');
    }
};