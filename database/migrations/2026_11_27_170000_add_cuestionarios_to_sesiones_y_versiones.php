<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Versionado de cuestionarios (Administración, 25-nov): corregir preguntas sin
 * perder la comparabilidad de los resultados.
 *
 * 1. Cada sesión guarda con qué cuestionarios se evaluó. Antes el informe leía
 *    los del proceso EN ESE MOMENTO: cambiar el proceso a otra versión hacía que
 *    un informe viejo mostrara preguntas que la persona nunca respondió.
 * 2. Cada cuestionario sabe su versión y de cuál viene.
 */
return new class extends Migration
{
    private const TIPOS = ['cognitivo', 'disc', 'situacional'];

    public function up(): void
    {
        Schema::table('sesiones_evaluacion', function (Blueprint $table) {
            foreach (self::TIPOS as $tipo) {
                $table->foreignId("cuestionario_{$tipo}_id")->nullable()->constrained('cuestionarios')->nullOnDelete();
            }
        });

        Schema::table('cuestionarios', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('tipo');
            $table->foreignId('version_de_id')->nullable()->after('version')->constrained('cuestionarios')->nullOnDelete();
        });

        // Las sesiones que ya existen se evaluaron con los cuestionarios que hoy tiene su proceso.
        $sesiones = DB::table('sesiones_evaluacion as s')
            ->join('evaluados as e', 'e.id', '=', 's.evaluado_id')
            ->join('invite_links as i', 'i.id', '=', 'e.invite_link_id')
            ->select('s.id', 'i.cuestionario_cognitivo_id', 'i.cuestionario_disc_id', 'i.cuestionario_situacional_id')
            ->get();
        foreach ($sesiones as $s) {
            DB::table('sesiones_evaluacion')->where('id', $s->id)->update([
                'cuestionario_cognitivo_id'   => $s->cuestionario_cognitivo_id,
                'cuestionario_disc_id'        => $s->cuestionario_disc_id,
                'cuestionario_situacional_id' => $s->cuestionario_situacional_id,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('cuestionarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('version_de_id');
            $table->dropColumn('version');
        });
        Schema::table('sesiones_evaluacion', function (Blueprint $table) {
            foreach (self::TIPOS as $tipo) {
                $table->dropConstrainedForeignId("cuestionario_{$tipo}_id");
            }
        });
    }
};
