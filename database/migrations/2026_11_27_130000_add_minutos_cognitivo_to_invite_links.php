<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiempo de la prueba de conocimiento por proceso (Administración, 25-nov).
 * Vacío = los 6 minutos de siempre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invite_links', function (Blueprint $table) {
            $table->unsignedSmallInteger('minutos_cognitivo')->nullable()->after('cuestionario_cognitivo_id');
        });
    }

    public function down(): void
    {
        Schema::table('invite_links', function (Blueprint $table) {
            $table->dropColumn('minutos_cognitivo');
        });
    }
};
