<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cuestionarios reutilizables: un banco con nombre y tipo (cognitivo|disc|situacional).
        Schema::create('cuestionarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo'); // cognitivo | disc | situacional
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Cada banco de preguntas pasa a pertenecer a un cuestionario.
        // (SQLite no permite añadir FK a tablas existentes; columna nullable + índice.)
        Schema::table('cognitivo_preguntas', fn (Blueprint $t) => $t->foreignId('cuestionario_id')->nullable()->index());
        Schema::table('disc_bloques', fn (Blueprint $t) => $t->foreignId('cuestionario_id')->nullable()->index());
        Schema::table('situacional_situaciones', fn (Blueprint $t) => $t->foreignId('cuestionario_id')->nullable()->index());

        // El proceso (invite link) elige qué cuestionario usar en cada fase.
        Schema::table('invite_links', function (Blueprint $t) {
            $t->foreignId('cuestionario_cognitivo_id')->nullable()->index();
            $t->foreignId('cuestionario_disc_id')->nullable()->index();
            $t->foreignId('cuestionario_situacional_id')->nullable()->index();
        });

        // Backfill: envolver lo ya sembrado en un "Cuestionario por defecto" por tipo.
        $now = now();
        $defaults = [];
        $mapa = [
            'cognitivo'   => ['Cuestionario cognitivo (por defecto)',   'cognitivo_preguntas'],
            'disc'        => ['Cuestionario DISC (por defecto)',        'disc_bloques'],
            'situacional' => ['Cuestionario situacional (por defecto)', 'situacional_situaciones'],
        ];
        foreach ($mapa as $tipo => [$nombre, $tabla]) {
            if (DB::table($tabla)->whereNull('cuestionario_id')->exists()) {
                $id = DB::table('cuestionarios')->insertGetId([
                    'nombre'     => $nombre,
                    'tipo'       => $tipo,
                    'activo'     => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table($tabla)->whereNull('cuestionario_id')->update(['cuestionario_id' => $id]);
                $defaults[$tipo] = $id;
            }
        }

        // Backfill de procesos existentes: apuntar cada fase habilitada a su default.
        if (isset($defaults['cognitivo'])) {
            DB::table('invite_links')->where('tiene_cognitivo', true)->update(['cuestionario_cognitivo_id' => $defaults['cognitivo']]);
        }
        if (isset($defaults['disc'])) {
            DB::table('invite_links')->where('tiene_disc', true)->update(['cuestionario_disc_id' => $defaults['disc']]);
        }
        if (isset($defaults['situacional'])) {
            DB::table('invite_links')->where('tiene_situacional', true)->update(['cuestionario_situacional_id' => $defaults['situacional']]);
        }
    }

    public function down(): void
    {
        Schema::table('invite_links', function (Blueprint $t) {
            $t->dropColumn(['cuestionario_cognitivo_id', 'cuestionario_disc_id', 'cuestionario_situacional_id']);
        });
        Schema::table('cognitivo_preguntas', fn (Blueprint $t) => $t->dropColumn('cuestionario_id'));
        Schema::table('disc_bloques', fn (Blueprint $t) => $t->dropColumn('cuestionario_id'));
        Schema::table('situacional_situaciones', fn (Blueprint $t) => $t->dropColumn('cuestionario_id'));
        Schema::dropIfExists('cuestionarios');
    }
};
