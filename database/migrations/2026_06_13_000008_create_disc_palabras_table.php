<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disc_palabras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disc_bloque_id')->constrained('disc_bloques')->cascadeOnDelete();
            $table->string('palabra');
            $table->string('eje', 1); // D|I|S|C (oculto al evaluado)
            $table->integer('orden'); // 1-4 dentro del bloque
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disc_palabras');
    }
};
