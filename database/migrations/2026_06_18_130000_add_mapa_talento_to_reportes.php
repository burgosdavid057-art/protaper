<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            // Pilar 4: mapa de talento cruzado (8 colores) + interpretación estratégica.
            $table->text('mapa_talento')->nullable()->after('diagnosticos_situacionales');
            $table->text('interpretacion_mapa')->nullable()->after('mapa_talento');
        });
    }

    public function down(): void
    {
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn(['mapa_talento', 'interpretacion_mapa']));
    }
};
