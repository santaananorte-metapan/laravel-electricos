<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos de la ficha de salida que la base de Eléctrica no tiene, porque su tabla
 * se creó antes de que se agregaran a la migración de salidas.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['ficha_no_equipo', 'ficha_motorista', 'ficha_codigo'] as $columna) {
            if (!Schema::hasColumn('salidas', $columna)) {
                Schema::table('salidas', fn (Blueprint $table) => $table->string($columna, 100)->nullable());
            }
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás: en una instalación nueva estos campos son de la migración de salidas
    }
};