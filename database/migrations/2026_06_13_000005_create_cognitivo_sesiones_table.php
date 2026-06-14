<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cognitivo_sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_evaluacion_id')->constrained('sesiones_evaluacion')->cascadeOnDelete();
            $table->timestamp('iniciada_at')->nullable();
            $table->timestamp('finalizada_at')->nullable();
            $table->integer('segundos_usados')->nullable();
            $table->boolean('tiempo_agotado')->default(false);
            $table->integer('correctas')->nullable();
            $table->integer('total_preguntas')->default(12);
            $table->decimal('score', 5, 2)->nullable(); // 0-100
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cognitivo_sesiones');
    }
};
