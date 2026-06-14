<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cognitivo_respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cognitivo_sesion_id')->constrained('cognitivo_sesiones')->cascadeOnDelete();
            $table->foreignId('cognitivo_pregunta_id')->constrained('cognitivo_preguntas');
            $table->string('respuesta_dada', 1); // A|B|C|D
            $table->boolean('es_correcta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cognitivo_respuestas');
    }
};
