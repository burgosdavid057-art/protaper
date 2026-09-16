<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_psicometricos', function (Blueprint $table) {
            $table->text('ajuste_competencias')->nullable()->after('disc_c');
        });
    }

    public function down(): void
    {
        Schema::table('reportes_psicometricos', fn (Blueprint $t) => $t->dropColumn('ajuste_competencias'));
    }
};
