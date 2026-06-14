<?php
// Campos adicionales: IP, términos, documentos para contratación

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->string('ip_registro', 45)->nullable()->after('ciudad');
            $table->boolean('acepta_terminos')->default(false)->after('ip_registro');
            $table->timestamp('terminos_aceptados_at')->nullable()->after('acepta_terminos');
            $table->string('cv_path')->nullable()->after('terminos_aceptados_at');
            $table->string('cedula_path')->nullable()->after('cv_path');
            $table->string('foto_path')->nullable()->after('cedula_path');
        });
    }

    public function down(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->dropColumn([
                'ip_registro', 'acepta_terminos', 'terminos_aceptados_at',
                'cv_path', 'cedula_path', 'foto_path',
            ]);
        });
    }
};
