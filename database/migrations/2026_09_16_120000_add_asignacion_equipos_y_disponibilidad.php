<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Convocatoria de entrenadores del Club Promesas.
 *
 *  - evaluados.disponibilidad: lo que el candidato declara al registrarse (días,
 *    franjas, sedes, ramas y etapas con experiencia). Sin esto la IA no puede
 *    proponer un grupo con horario real.
 *  - reportes.asignacion_equipos: los grupos del Club que la IA propone
 *    (json), con el puntaje determinístico de cada uno.
 *  - reportes.extras_ia: arquetipo del entrenador, preguntas para la entrevista y
 *    plan de inducción (json).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->text('disponibilidad')->nullable()->after('desempeno_kpi');
        });

        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            $table->text('asignacion_equipos')->nullable()->after('compatibilidad_interna');
            $table->text('extras_ia')->nullable()->after('asignacion_equipos');
        });
    }

    public function down(): void
    {
        Schema::table('evaluados', fn (Blueprint $t) => $t->dropColumn('disponibilidad'));
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn(['asignacion_equipos', 'extras_ia']));
    }
};
