<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Marca un proceso como evaluación de EMPLEADOS INTERNOS (movilidad/auditoría de talento).
        Schema::table('invite_links', function (Blueprint $table) {
            $table->boolean('es_interno')->default(false)->after('tiene_situacional');
        });

        // Desempeño real (KPI 0-100) del empleado, lo ingresa Gestión Humana.
        Schema::table('evaluados', function (Blueprint $table) {
            $table->integer('desempeno_kpi')->nullable()->after('otros_docs');
        });

        // Resultado del módulo interno en el informe.
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            $table->text('movilidad_interna')->nullable()->after('colores_perfil');
            $table->integer('compatibilidad_interna')->nullable()->after('movilidad_interna');
        });
    }

    public function down(): void
    {
        Schema::table('invite_links', fn (Blueprint $t) => $t->dropColumn('es_interno'));
        Schema::table('evaluados', fn (Blueprint $t) => $t->dropColumn('desempeno_kpi'));
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn(['movilidad_interna', 'compatibilidad_interna']));
    }
};
