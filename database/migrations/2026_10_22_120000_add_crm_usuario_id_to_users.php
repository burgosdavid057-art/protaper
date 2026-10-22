<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuentas del equipo que entran desde el CRM del Club: se enlazan por el id de
 * `usuarios` del CRM, no por el correo (allá puede faltar o cambiar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('crm_usuario_id')->nullable()->unique()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['crm_usuario_id']);
            $table->dropColumn('crm_usuario_id');
        });
    }
};
