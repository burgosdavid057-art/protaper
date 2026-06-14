<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('situacional_respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_evaluacion_id')->constrained('sesiones_evaluacion')->cascadeOnDelete();
            $table->foreignId('situacional_situacion_id')->constrained('situacional_situaciones');
            $table->foreignId('situacional_opcion_id')->constrained('situacional_opciones');
            $table->string('rasgo_personalidad_snapshot'); // snapshot del rasgo al momento de responder
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('situacional_respuestas');
    }
};
