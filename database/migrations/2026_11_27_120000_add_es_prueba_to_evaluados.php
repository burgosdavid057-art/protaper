<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registros de prueba (Administración, 25-nov): no salen en el tablero de
 * equipos y son los únicos que se pueden borrar desde la ficha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->boolean('es_prueba')->default(false)->after('ruta');
        });
    }

    public function down(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->dropColumn('es_prueba');
        });
    }
};
