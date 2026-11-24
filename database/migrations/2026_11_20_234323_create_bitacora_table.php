<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario_nombre')->nullable();   // copia, por si el usuario se elimina
            $table->string('usuario_rol', 50)->nullable();  // rol que tenía en ese momento
            $table->string('evento', 30);                   // login, logout, login_fallido, bloqueo, creado, modificado, eliminado
            $table->string('modulo', 60)->nullable();
            $table->string('entidad_tipo')->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->string('descripcion', 500);
            $table->json('antes')->nullable();
            $table->json('despues')->nullable();
            $table->string('correo')->nullable();           // correo del usuario o el que se intentó usar
            $table->string('ip', 45)->nullable();
            $table->string('navegador', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index(['evento', 'created_at']);
            $table->index('correo');
            $table->index('ip');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
    }
};