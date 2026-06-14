<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invite_links', function (Blueprint $table) {
            $table->boolean('tiene_cognitivo')->default(true)->after('activo');
            $table->boolean('tiene_disc')->default(true)->after('tiene_cognitivo');
            $table->boolean('tiene_situacional')->default(true)->after('tiene_disc');
        });
    }

    public function down(): void
    {
        Schema::table('invite_links', function (Blueprint $table) {
            $table->dropColumn(['tiene_cognitivo', 'tiene_disc', 'tiene_situacional']);
        });
    }
};
