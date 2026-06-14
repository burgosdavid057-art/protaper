<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invite_link_id')->constrained()->restrictOnDelete();
            $table->string('cedula', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('cargo');
            $table->string('area');
            $table->string('ruta'); // A|B
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluados');
    }
};
