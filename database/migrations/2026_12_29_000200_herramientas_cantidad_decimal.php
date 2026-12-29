<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las cantidades de herramientas pasan de entero a 2 decimales.
 */
return new class extends Migration
{
    private array $tablas = [
        'herramientas',
        'histo_herramienta_reg_deta',
        'histo_herramienta_salida_deta',
        'herramienta_pendiente',
        'histo_herramienta_reingreso',
        'histo_herramienta_descartada',
    ];

    public function up(): void
    {
        foreach ($this->tablas as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->decimal('cantidad', 12, 2)->change());
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás: volver a entero redondearía las cantidades guardadas
    }
};
