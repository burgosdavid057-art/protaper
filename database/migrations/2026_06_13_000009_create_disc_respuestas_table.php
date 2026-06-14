<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disc_respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_evaluacion_id')->constrained('sesiones_evaluacion')->cascadeOnDelete();
            $table->foreignId('disc_bloque_id')->constrained('disc_bloques');
            $table->foreignId('mas_id')->constrained('disc_palabras'); // el + elegido
            $table->foreignId('menos_id')->constrained('disc_palabras'); // el - elegido
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disc_respuestas');
    }
};
