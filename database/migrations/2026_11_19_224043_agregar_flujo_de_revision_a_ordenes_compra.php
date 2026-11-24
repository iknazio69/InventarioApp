<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El estado deja de ser enum para poder agregar en_revision, aprobada y rechazada
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->string('estado')->default('borrador')->change();
        });

        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->text('motivo_rechazo')->nullable()->after('notas');
            $table->foreignId('revisada_por')->nullable()->after('motivo_rechazo')->constrained('users')->nullOnDelete();
            $table->timestamp('revisada_at')->nullable()->after('revisada_por');
            $table->timestamp('enviada_revision_at')->nullable()->after('revisada_at');
        });
    }

    public function down(): void
    {
        DB::table('ordenes_compra')
            ->whereIn('estado', ['en_revision', 'aprobada', 'rechazada'])
            ->update(['estado' => 'borrador']);

        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropForeign(['revisada_por']);
            $table->dropColumn(['motivo_rechazo', 'revisada_por', 'revisada_at', 'enviada_revision_at']);
            $table->enum('estado', ['borrador', 'enviada', 'recibida'])->default('borrador')->change();
        });
    }
};