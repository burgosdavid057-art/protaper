<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluado_id')->constrained('evaluados')->cascadeOnDelete();
            // pendiente | fase_1 | fase_2 | fase_3 | completada
            $table->string('estado')->default('pendiente');
            $table->timestamp('iniciada_at')->nullable();
            $table->timestamp('completada_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_evaluacion');
    }
};
