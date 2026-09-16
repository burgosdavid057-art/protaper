<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            // Diagnóstico conductual + ruta de capacitación por cada situación de la Fase 3 (Pilar 3).
            $table->text('diagnosticos_situacionales')->nullable()->after('ajuste_competencias');
        });
    }

    public function down(): void
    {
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn('diagnosticos_situacionales'));
    }
};
