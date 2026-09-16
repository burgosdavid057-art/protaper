<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            $table->text('analisis_cv')->nullable()->after('interpretacion_mapa');
            $table->integer('puntaje_experiencia')->nullable()->after('analisis_cv'); // 0-100 según el CV
            $table->integer('compatibilidad')->nullable()->after('puntaje_experiencia'); // 0-100 con el cargo
        });
    }

    public function down(): void
    {
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn([
            'analisis_cv', 'puntaje_experiencia', 'compatibilidad',
        ]));
    }
};
