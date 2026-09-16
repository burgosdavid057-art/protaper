<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada opción situacional puede mapear a un COLOR (competencia) y un ROL sugerido.
        // Esto habilita la "Prueba General de Descubrimiento de Talento".
        Schema::table('situacional_opciones', function (Blueprint $table) {
            $table->string('color')->nullable()->after('rasgo_personalidad');
            $table->string('rol_sugerido')->nullable()->after('color');
        });

        // El informe guarda el diagnóstico cruzado del perfil general.
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            $table->text('perfil_general')->nullable()->after('interpretacion_mapa');
            $table->text('colores_perfil')->nullable()->after('perfil_general'); // tally por color (json)
        });
    }

    public function down(): void
    {
        Schema::table('situacional_opciones', fn (Blueprint $t) => $t->dropColumn(['color', 'rol_sugerido']));
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn(['perfil_general', 'colores_perfil']));
    }
};
