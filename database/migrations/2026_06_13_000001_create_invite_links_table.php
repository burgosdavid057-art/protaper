<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invite_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('cargo');
            $table->string('area');
            $table->string('ruta')->default('A'); // A=seleccion, B=desarrollo
            $table->string('nombre_evaluacion')->nullable();
            $table->integer('max_uses')->default(1);
            $table->integer('uses')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invite_links');
    }
};
