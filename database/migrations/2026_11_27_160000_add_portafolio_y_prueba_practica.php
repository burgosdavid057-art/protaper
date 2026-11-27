<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diseñador gráfico y audiovisual (Administración, 25-nov): portafolio
 * obligatorio en el registro y casilla para el resultado de la prueba
 * práctica. Cada proceso decide si los pide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invite_links', function (Blueprint $table) {
            $table->boolean('pide_portafolio')->default(false)->after('es_interno');
            $table->boolean('tiene_prueba_practica')->default(false)->after('pide_portafolio');
        });

        Schema::table('evaluados', function (Blueprint $table) {
            $table->string('portafolio_url', 500)->nullable()->after('otros_docs');
            $table->json('prueba_practica')->nullable()->after('portafolio_url');
        });

        // El proceso del diseñador ya existe en producción: se marca aquí.
        DB::table('invite_links')
            ->where('cargo', 'Diseñador gráfico y audiovisual')
            ->update(['pide_portafolio' => true, 'tiene_prueba_practica' => true]);
    }

    public function down(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->dropColumn(['portafolio_url', 'prueba_practica']);
        });
        Schema::table('invite_links', function (Blueprint $table) {
            $table->dropColumn(['pide_portafolio', 'tiene_prueba_practica']);
        });
    }
};
