<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('situacional_situaciones', function (Blueprint $table) {
            $table->id();
            $table->integer('orden');
            $table->text('enunciado');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('situacional_situaciones');
    }
};
