<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_psicometricos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_evaluacion_id')->unique()->constrained('sesiones_evaluacion')->cascadeOnDelete();
            // Fase 1
            $table->decimal('score_cognitivo', 5, 2)->nullable();
            // Fase 2 DISC
            $table->string('disc_perfil_dominante')->nullable();
            $table->integer('disc_d')->nullable();
            $table->integer('disc_i')->nullable();
            $table->integer('disc_s')->nullable();
            $table->integer('disc_c')->nullable();
            // IA — 8 indicadores generados
            $table->string('estado')->default('pending'); // pending|processing|completed|failed
            $table->text('aptitud_cargo')->nullable();
            $table->text('fortalezas')->nullable();
            $table->text('areas_desarrollo')->nullable();
            $table->text('estilo_trabajo')->nullable();
            $table->text('manejo_presion')->nullable();
            $table->text('relaciones_interpersonales')->nullable();
            $table->text('liderazgo_y_toma_decisiones')->nullable();
            $table->text('recomendacion_final')->nullable();
            $table->text('payload_ia')->nullable(); // JSON enviado a la IA (auditoría)
            $table->text('respuesta_ia_raw')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('generado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_psicometricos');
    }
};
