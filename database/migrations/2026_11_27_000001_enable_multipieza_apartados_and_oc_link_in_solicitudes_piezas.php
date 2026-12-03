<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Eliminar candado de 1 sola solicitud activa por equipo si existiera en este entorno
        if ($this->tieneIndice('solicitudes_piezas', 'solicitudes_piezas_active_equipo_unique')) {
            DB::statement('ALTER TABLE solicitudes_piezas DROP INDEX solicitudes_piezas_active_equipo_unique');
        }

        if (Schema::hasColumn('solicitudes_piezas', 'active_equipo_id')) {
            DB::statement('ALTER TABLE solicitudes_piezas DROP COLUMN active_equipo_id');
        }

        // 2. Agregar estado APARTADA al ENUM de estatus
        DB::statement("
            ALTER TABLE solicitudes_piezas
            MODIFY COLUMN estatus ENUM(
                'PENDIENTE',
                'APARTADA',
                'SURTIDA_INVENTARIO',
                'PENDIENTE_COMPRA',
                'COMPRADA',
                'CANCELADA',
                'CONFIRMADA',
                'REQUIERE_REASIGNACION'
            ) NOT NULL DEFAULT 'PENDIENTE'
        ");

        // 3. Vincular directamente la solicitud de pieza con la partida de Orden de Compra
        if (! Schema::hasColumn('solicitudes_piezas', 'compra_inventario_item_id')) {
            Schema::table('solicitudes_piezas', function (Blueprint $table) {
                $table->foreignId('compra_inventario_item_id')
                    ->nullable()
                    ->after('inventario_pieza_id')
                    ->constrained('compras_inventario_items')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('solicitudes_piezas', 'compra_inventario_item_id')) {
            Schema::table('solicitudes_piezas', function (Blueprint $table) {
                $table->dropForeign(['compra_inventario_item_id']);
                $table->dropColumn('compra_inventario_item_id');
            });
        }

        DB::table('solicitudes_piezas')
            ->where('estatus', 'APARTADA')
            ->update(['estatus' => 'PENDIENTE']);

        DB::statement("
            ALTER TABLE solicitudes_piezas
            MODIFY COLUMN estatus ENUM(
                'PENDIENTE',
                'SURTIDA_INVENTARIO',
                'PENDIENTE_COMPRA',
                'COMPRADA',
                'CANCELADA',
                'CONFIRMADA',
                'REQUIERE_REASIGNACION'
            ) NOT NULL DEFAULT 'PENDIENTE'
        ");
    }

    private function tieneIndice(string $table, string $indexName): bool
    {
        return ! empty(DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]));
    }
};
