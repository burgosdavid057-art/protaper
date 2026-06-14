<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disc_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_evaluacion_id')->constrained('sesiones_evaluacion')->cascadeOnDelete();
            $table->integer('d_mas')->default(0);
            $table->integer('i_mas')->default(0);
            $table->integer('s_mas')->default(0);
            $table->integer('c_mas')->default(0);
            $table->integer('d_menos')->default(0);
            $table->integer('i_menos')->default(0);
            $table->integer('s_menos')->default(0);
            $table->integer('c_menos')->default(0);
            $table->string('perfil_dominante')->nullable(); // D|I|S|C|DI|SC...
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disc_scores');
    }
};
