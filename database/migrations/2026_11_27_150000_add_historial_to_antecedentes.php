<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Los antecedentes se repiten cada año con el personal actual (Administración,
 * 25-nov): al registrar una consulta nueva, la anterior pasa al historial con
 * su resultado y su certificado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antecedentes', function (Blueprint $table) {
            $table->json('historial')->nullable()->after('verificado_at');
        });
    }

    public function down(): void
    {
        Schema::table('antecedentes', function (Blueprint $table) {
            $table->dropColumn('historial');
        });
    }
};
