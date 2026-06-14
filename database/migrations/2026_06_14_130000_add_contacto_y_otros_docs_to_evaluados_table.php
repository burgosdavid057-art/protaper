<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->string('telefono', 30)->nullable()->after('ciudad');
            $table->string('direccion')->nullable()->after('telefono');
            $table->json('otros_docs')->nullable()->after('foto_path');
        });
    }

    public function down(): void
    {
        Schema::table('evaluados', function (Blueprint $table) {
            $table->dropColumn(['telefono', 'direccion', 'otros_docs']);
        });
    }
};
