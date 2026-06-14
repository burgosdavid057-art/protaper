<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cognitivo_preguntas', function (Blueprint $table) {
            $table->id();
            $table->integer('orden');
            $table->text('enunciado');
            $table->string('opcion_a');
            $table->string('opcion_b');
            $table->string('opcion_c');
            $table->string('opcion_d');
            $table->string('respuesta_correcta', 1); // A|B|C|D
            $table->string('categoria')->nullable(); // para clasificacion
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cognitivo_preguntas');
    }
};
