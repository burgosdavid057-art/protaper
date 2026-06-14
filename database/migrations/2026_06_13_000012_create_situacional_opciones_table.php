<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('situacional_opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('situacional_situacion_id')->constrained('situacional_situaciones')->cascadeOnDelete();
            $table->string('letra', 1); // A|B|C|D
            $table->text('texto');
            $table->string('rasgo_personalidad'); // string para la IA
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('situacional_opciones');
    }
};
