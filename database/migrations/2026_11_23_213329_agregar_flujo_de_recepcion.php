<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Una orden puede no tener proveedor (donaciones, traslados).
        //    De paso, eliminar un proveedor ya no borra sus órdenes: quedan "sin proveedor".
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropForeign(['proveedor_id']);
        });
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->unsignedBigInteger('proveedor_id')->nullable()->change();
        });
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->foreign('proveedor_id')->references('id')->on('proveedores')->nullOnDelete();
        });

        // 2. Origen y datos de recepción de la orden
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->string('tipo', 20)->default('normal')->after('estado');
            $table->string('motivo_manual', 30)->nullable()->after('tipo');
            $table->string('documento_respaldo')->nullable()->after('motivo_manual');
            $table->text('observacion_recepcion')->nullable()->after('notas');
            $table->foreignId('recibida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recibida_at')->nullable();
        });

        // 3. Productos: ¿tienen fecha de vencimiento?
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('requiere_vencimiento')->default(true)->after('stock_minimo');
        });

        // 4. Lotes: pertenecen a una orden de compra
        Schema::table('lotes', function (Blueprint $table) {
            $table->foreignId('orden_compra_id')->nullable()->after('id')->constrained('ordenes_compra')->restrictOnDelete();
            $table->foreignId('orden_compra_item_id')->nullable()->after('orden_compra_id')->constrained('ordenes_compra_items')->restrictOnDelete();
            $table->unsignedInteger('cantidad_inicial')->default(0)->after('cantidad');
            $table->text('observacion')->nullable();
        });
        Schema::table('lotes', function (Blueprint $table) {
            $table->date('fecha_vencimiento')->nullable()->change();
        });

        // 5. Movimientos: con la orden de compra
        Schema::table('movimientos', function (Blueprint $table) {
            $table->foreignId('orden_compra_id')->nullable()->after('lote_id')->constrained('ordenes_compra')->nullOnDelete();
        });

        $this->migrarLotesExistentes();
    }

    // Regla "todo lote tiene una OC": los lotes anteriores quedan en órdenes manuales ya recibidas
    private function migrarLotesExistentes(): void
    {
        $usuarioPorDefecto = DB::table('users')->orderBy('id')->value('id');

        // Cantidad con la que entró cada lote, según sus movimientos de entrada
        DB::statement("UPDATE lotes SET cantidad_inicial = COALESCE(NULLIF((SELECT SUM(m.cantidad) FROM movimientos m WHERE m.lote_id = lotes.id AND m.tipo = 'entrada'), 0), cantidad)");

        $grupos = DB::table('lotes')->get()->groupBy(fn ($l) => $l->recepcion_id ?? 'solo-' . $l->id);

        foreach ($grupos as $lotes) {
            $primero = $lotes->first();
            $recepcion = $primero->recepcion_id ? DB::table('recepciones')->find($primero->recepcion_id) : null;

            $ordenId = DB::table('ordenes_compra')->insertGetId([
                'proveedor_id' => $recepcion->proveedor_id ?? null,
                'user_id' => $recepcion->user_id ?? $usuarioPorDefecto,
                'estado' => 'recibida',
                'tipo' => 'manual',
                'motivo_manual' => 'otro',
                'fecha' => $recepcion->fecha_ingreso ?? $primero->fecha_ingreso,
                'notas' => 'Lote registrado antes del flujo de recepción' . ($primero->numero_lote ? ' (N° ' . $primero->numero_lote . ')' : ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lotes as $lote) {
                $itemId = DB::table('ordenes_compra_items')->insertGetId([
                    'orden_compra_id' => $ordenId,
                    'producto_id' => $lote->producto_id,
                    'cantidad' => $lote->cantidad_inicial,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('lotes')->where('id', $lote->id)->update([
                    'orden_compra_id' => $ordenId,
                    'orden_compra_item_id' => $itemId,
                ]);

                DB::table('movimientos')->where('lote_id', $lote->id)->update(['orden_compra_id' => $ordenId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['orden_compra_id']);
            $table->dropColumn('orden_compra_id');
        });

        Schema::table('lotes', function (Blueprint $table) {
            $table->dropForeign(['orden_compra_id']);
            $table->dropForeign(['orden_compra_item_id']);
            $table->dropColumn(['orden_compra_id', 'orden_compra_item_id', 'cantidad_inicial', 'observacion']);
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('requiere_vencimiento');
        });

        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropForeign(['recibida_por']);
            $table->dropColumn(['tipo', 'motivo_manual', 'documento_respaldo', 'observacion_recepcion', 'recibida_por', 'recibida_at']);
        });
    }
};