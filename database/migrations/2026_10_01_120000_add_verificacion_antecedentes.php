<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verificación de antecedentes del candidato (Policía, Procuraduría,
 * Contraloría, REDAM e inhabilidades por delitos sexuales contra menores).
 *
 *  - evaluados: tipo y fecha de expedición del documento (la consulta de la
 *    Ley 1918 los pide) y la autorización expresa del candidato para consultar
 *    sus antecedentes (Ley 1581 de 2012).
 *  - antecedentes: una fila por candidato y fuente, con lo que encontró quien
 *    consultó y el certificado que subió como soporte.
 *
 * Las consultas oficiales tienen CAPTCHA o piden el usuario del titular: no se
 * automatizan. El Club consulta en la página oficial y registra aquí el resultado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->string('tipo_documento', 4)->default('CC')->after('cedula');
            $table->date('fecha_expedicion')->nullable()->after('tipo_documento');
            $table->boolean('autoriza_antecedentes')->default(false)->after('terminos_aceptados_at');
            $table->timestamp('antecedentes_autorizados_at')->nullable()->after('autoriza_antecedentes');
            // Texto corto: "registro" (lo aceptó al registrarse) o "en papel por <admin>".
            $table->string('antecedentes_autorizacion_origen', 120)->nullable()->after('antecedentes_autorizados_at');
        });

        Schema::create('antecedentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluado_id')->constrained('evaluados')->cascadeOnDelete();
            $table->string('fuente', 30);
            $table->string('estado', 20)->default('pendiente');
            $table->text('observacion')->nullable();
            $table->string('soporte_path')->nullable();
            $table->foreignId('verificado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verificado_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluado_id', 'fuente']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antecedentes');
        Schema::table('evaluados', fn (Blueprint $t) => $t->dropColumn([
            'tipo_documento', 'fecha_expedicion', 'autoriza_antecedentes',
            'antecedentes_autorizados_at', 'antecedentes_autorizacion_origen',
        ]));
    }
};
