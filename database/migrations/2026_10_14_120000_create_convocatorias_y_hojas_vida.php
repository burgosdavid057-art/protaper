<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de selección de hojas de vida (config/hojas_vida.php).
 *
 *  - convocatorias: lo que busca una agencia de práctica. Requisitos y
 *    excluyentes son listas de frases (el perfil que se compara con cada HV).
 *    El `token` es el link público para que los estudiantes suban su HV.
 *  - hojas_vida: cada archivo recibido (en lote por la coordinación o por el
 *    link), su texto extraído y el resultado del análisis con su evidencia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convocatorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->string('agencia', 150);
            $table->string('cargo', 150)->nullable();        // p. ej. "Practicante de psicología organizacional"
            $table->string('ambito', 30);                    // clave de config('hojas_vida.ambitos')
            $table->string('periodo', 10)->nullable();       // 2026-2
            $table->text('descripcion')->nullable();         // lo que la agencia cuenta de la práctica
            $table->json('requisitos')->nullable();          // frases: lo que se busca (peso completo)
            $table->json('deseables')->nullable();           // frases: suman, pero pesan la mitad
            $table->json('excluyentes')->nullable();         // frases: si no lo cumple, no va
            $table->unsignedTinyInteger('semestre_minimo')->nullable();
            $table->string('nivel_practica', 4)->nullable(); // I | II | null = cualquiera
            $table->unsignedTinyInteger('peso_guia')->default(40);
            $table->unsignedTinyInteger('por_grupo')->default(3);
            $table->boolean('link_activo')->default(true);
            $table->unsignedSmallInteger('max_envios')->default(200);
            $table->timestamps();
        });

        Schema::create('hojas_vida', function (Blueprint $table) {
            $table->id();
            $table->foreignId('convocatoria_id')->constrained('convocatorias')->cascadeOnDelete();
            $table->string('origen', 10);                    // lote | link

            // Archivo (disco privado `local`).
            $table->string('archivo_path');
            $table->string('archivo_nombre', 255);           // nombre original (se evalúa)
            $table->string('archivo_ext', 8);
            $table->unsignedInteger('archivo_bytes');
            $table->char('archivo_hash', 64);
            $table->string('foto_path')->nullable();         // foto extraída de la HV

            // Datos: los declarados en el link o los detectados en el texto.
            $table->string('nombre', 150)->nullable();
            $table->string('documento', 20)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('celular', 20)->nullable();
            $table->unsignedTinyInteger('semestre')->nullable();
            $table->string('nivel_practica', 4)->nullable();
            $table->timestamp('consentimiento_at')->nullable();
            $table->string('ip', 45)->nullable();

            // Extracción.
            $table->longText('texto')->nullable();
            $table->json('hechos')->nullable();              // lo que las reglas detectaron

            // Análisis.
            $table->string('estado', 12)->default('pendiente'); // pendiente | procesando | analizada | fallida
            $table->timestamp('procesando_desde')->nullable();
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('error', 255)->nullable();
            $table->unsignedTinyInteger('puntaje_guia')->nullable();
            $table->unsignedTinyInteger('puntaje_perfil')->nullable();
            $table->unsignedTinyInteger('puntaje_total')->nullable();
            $table->string('banda', 8)->nullable();          // alta | media | baja
            $table->string('veredicto', 16)->nullable();     // adecuado | parcial | no_adecuado
            $table->boolean('falla_excluyente')->default(false);
            $table->json('guia')->nullable();                // criterio => {estado, evidencia, fuente}
            $table->json('perfil')->nullable();              // [{requisito, estado, evidencia}]
            $table->json('excluyentes')->nullable();         // [{requisito, cumple, evidencia}]
            $table->json('fortalezas')->nullable();
            $table->json('mejoras')->nullable();
            $table->json('alertas')->nullable();
            $table->text('resumen')->nullable();
            $table->string('modelo', 60)->nullable();
            $table->timestamp('analizada_at')->nullable();
            $table->timestamps();

            // El mismo archivo dos veces en una convocatoria es un duplicado.
            $table->unique(['convocatoria_id', 'archivo_hash']);
            $table->index(['convocatoria_id', 'estado']);
            $table->index(['convocatoria_id', 'documento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hojas_vida');
        Schema::dropIfExists('convocatorias');
    }
};
