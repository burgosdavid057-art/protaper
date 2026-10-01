<?php

namespace Tests\Feature;

use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Models\User;
use App\Services\EquiposClubService;
use App\Services\MapaTalentoService;
use App\Services\PerfilCargoService;
use App\Services\ReporteIAService;
use Database\Seeders\EntrenadorBaloncestoSeeder as Semilla;
use Database\Seeders\Entrenadores\Bancos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Convocatoria de entrenadores del Club Promesas: bancos de preguntas,
 * procesos, perfiles, mapa deportivo, grupos del Club, asignación y el
 * recorrido completo del candidato.
 */
class EntrenadorBaloncestoTest extends TestCase
{
    use RefreshDatabase;

    /** Palabras clave del mapa deportivo: una opción mala no puede tener ninguna. */
    private const CLAVES = ['pedagog', 'formativ', 'ensena', 'progresi', 'aprendizaje', 'lider', 'autoridad', 'asertiv',
        'firmeza', 'comunica', 'motiva', 'escucha', 'empat', 'dialogo', 'autocontrol', 'calma', 'control emocional',
        'familia', 'acudiente', 'mediaci', 'planific', 'metodo', 'protocolo', 'registro', 'tactic', 'lectura de juego', 'ajuste'];

    protected function setUp(): void
    {
        parent::setUp();
        // Los reintentos ante 429/5xx esperan de verdad: aquí no.
        \Illuminate\Support\Sleep::fake();
    }

    private function sembrar(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);
    }

    private static function normal(string $t): string
    {
        return Str::lower(Str::ascii($t));
    }

    // ── Bancos y procesos ────────────────────────────────────────────────────

    public function test_crea_todos_los_cuestionarios_y_un_proceso_por_perfil(): void
    {
        $this->sembrar();

        foreach (Bancos::cognitivas() as $nombre => $preguntas) {
            $c = Cuestionario::where('nombre', $nombre)->firstOrFail();
            $this->assertSame(12, $c->itemsCount(), $nombre);
            // La correcta repartida 3/3/3/3 y apuntando a una opción que existe.
            $letras = $c->preguntasCognitivo->countBy('respuesta_correcta')->sortKeys()->all();
            $this->assertSame(['A' => 3, 'B' => 3, 'C' => 3, 'D' => 3], $letras, $nombre);
            foreach ($c->preguntasCognitivo as $i => $p) {
                $this->assertSame($preguntas[$i][1], $p->{'opcion_' . strtolower($p->respuesta_correcta)}, "{$nombre} #{$p->orden}");
            }
        }
        foreach (array_keys(Bancos::discs()) as $nombre) {
            $this->assertSame(8, Cuestionario::where('nombre', $nombre)->firstOrFail()->itemsCount());
        }
        foreach (array_keys(Bancos::situacionales()) as $nombre) {
            $this->assertSame(8, Cuestionario::where('nombre', $nombre)->firstOrFail()->itemsCount());
        }

        $procesos = InviteLink::where('area', Semilla::AREA)->get();
        $this->assertCount(count(Semilla::PROCESOS), $procesos);
        foreach ($procesos as $p) {
            $this->assertTrue($p->isValid());
            $this->assertSame(['cognitivo', 'disc', 'situacional'], $p->fasesHabilitadas());
            $this->assertContains($p->cargo, config('cargos.por_area')[Semilla::AREA]);
        }
        $mini = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Minibaloncesto')->first();
        $this->assertSame(Bancos::MINI_COG, $mini->cuestionarioCognitivo->nombre);
        $this->assertSame(Bancos::MINI_SIT, $mini->cuestionarioSituacional->nombre);
    }

    public function test_es_idempotente_y_reapunta_solo_procesos_sin_uso(): void
    {
        $this->sembrar();
        $usado = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Competencia')->first();
        $libre = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Minibaloncesto')->first();
        $otro = Cuestionario::create(['nombre' => 'Otro', 'tipo' => 'situacional', 'activo' => true]);
        $usado->update(['uses' => 3, 'cuestionario_situacional_id' => $otro->id]);
        $libre->update(['cuestionario_situacional_id' => $otro->id]);

        $this->seed(Semilla::class);

        $total = count(Bancos::cognitivas()) + count(Bancos::discs()) + count(Bancos::situacionales());
        $this->assertSame($total, Cuestionario::where('nombre', '!=', 'Otro')->count());
        $this->assertSame(count(Semilla::PROCESOS), InviteLink::where('area', Semilla::AREA)->count());
        $this->assertSame($otro->id, $usado->fresh()->cuestionario_situacional_id, 'un proceso con candidatos no se toca');
        $this->assertNotSame($otro->id, $libre->fresh()->cuestionario_situacional_id);
    }

    public function test_cada_cargo_deportivo_tiene_perfil_propio(): void
    {
        $perfiles = app(PerfilCargoService::class);

        foreach (config('cargos.por_area')[Semilla::AREA] as $cargo) {
            $this->assertTrue($perfiles->esDeportivo(Semilla::AREA, $cargo), $cargo);
            $this->assertNotSame('Deportiva (baloncesto)', $perfiles->resolver(Semilla::AREA, $cargo)['nombre'], $cargo);
        }
        $this->assertSame(65, $perfiles->resolver(Semilla::AREA, 'Entrenador de baloncesto — Competencia')['cognitivo_min']);
        $this->assertFalse($perfiles->esDeportivo('Financiero', 'Analista financiero'));
    }

    public function test_las_opciones_estan_bien_marcadas_y_la_mejor_no_siempre_es_la_misma_letra(): void
    {
        $this->sembrar();
        $mejores = Semilla::mejores();

        foreach (array_keys(Bancos::situacionales()) as $nombre) {
            $this->assertGreaterThan(1, count(array_unique($mejores[$nombre])), "{$nombre}: la mejor siempre en la misma letra");

            $situaciones = SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', $nombre))
                ->with('opciones')->orderBy('orden')->get();
            foreach ($situaciones as $s) {
                $this->assertCount(4, $s->opciones);
                foreach ($s->opciones as $o) {
                    $r = self::normal($o->rasgo_personalidad);
                    $riesgo = (bool) preg_match('/riesgo critico|falta etica/', $r);
                    if ($o->letra === $mejores[$nombre][$s->orden]) {
                        $this->assertFalse($riesgo, "{$nombre} #{$s->orden}: la mejor tiene marca de riesgo");
                        continue;
                    }
                    foreach (self::CLAVES as $clave) {
                        $this->assertStringNotContainsString($clave, $r, "{$nombre} #{$s->orden}{$o->letra} suma en «{$clave}» siendo mala");
                    }
                    if ($riesgo) {
                        $this->assertMatchesRegularExpression('/^(riesgo critico|falta etica)/', $r, "{$nombre} #{$s->orden}{$o->letra}");
                    }
                }
            }
        }

        $proteccion = SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', Bancos::PROTECCION_SIT))
            ->with('opciones')->get()->flatMap->opciones
            ->filter(fn ($o) => preg_match('/^(riesgo critico|falta etica)/', self::normal($o->rasgo_personalidad)));
        $this->assertGreaterThanOrEqual(8, $proteccion->count(), 'el filtro de protección necesita muchas opciones de riesgo');
    }

    // ── Mapa deportivo ──────────────────────────────────────────────────────

    /** Registros de las respuestas elegidas en un cuestionario. */
    private function registros(string $nombre, callable $elegir): array
    {
        return SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', $nombre))
            ->with('opciones')->orderBy('orden')->get()
            ->map(fn ($s) => $s->opciones->firstWhere('letra', $elegir($s->orden))->rasgo_personalidad)
            ->all();
    }

    public function test_el_mapa_deportivo_distingue_al_buen_candidato_del_riesgoso(): void
    {
        $this->sembrar();
        $mapas = app(MapaTalentoService::class);
        $disc = ['D' => 2, 'I' => 2, 'S' => 2, 'C' => 2];
        $mejores = Semilla::mejores()[Bancos::GENERAL_SIT];

        $bueno = $mapas->calcular(75, $disc, Semilla::AREA, $this->registros(Bancos::GENERAL_SIT, fn ($o) => $mejores[$o]));
        $this->assertSame(array_keys(MapaTalentoService::COLORES_DEPORTIVO), array_keys($bueno));
        foreach ($bueno as $competencia => $pct) {
            $this->assertGreaterThanOrEqual(55, $pct, "{$competencia} del candidato ideal");
        }

        // Situación 3: la opción del chat secreto con el menor.
        $chatSecreto = SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', Bancos::GENERAL_SIT))
            ->where('orden', 3)->first()->opciones
            ->first(fn ($o) => str_contains($o->rasgo_personalidad, 'conversación privada'))->letra;
        $riesgoso = $mapas->calcular(75, $disc, Semilla::AREA,
            $this->registros(Bancos::GENERAL_SIT, fn ($o) => $o === 3 ? $chatSecreto : $mejores[$o]));
        $this->assertLessThan(40, $riesgoso['Proteccion_Etica']);

        $empresa = $mapas->calcular(75, $disc, 'Financiero', []);
        $this->assertSame(MapaTalentoService::COLORES, MapaTalentoService::definiciones($empresa));
        $this->assertSame(MapaTalentoService::COLORES_DEPORTIVO, MapaTalentoService::definiciones($bueno));
    }

    // ── Grupos del Club ─────────────────────────────────────────────────────

    public function test_los_grupos_salen_del_respaldo_sin_datos_personales(): void
    {
        $grupos = app(EquiposClubService::class)->grupos();

        $this->assertCount(14, $grupos);
        $this->assertSame('respaldo', $grupos[0]['fuente']);
        $this->assertEqualsCanonicalizing(['Minibaloncesto', 'Formación', 'Competencia'], array_values(array_unique(array_column($grupos, 'etapa'))));
        $this->assertEqualsCanonicalizing(['Belén', 'María Luisa'], array_values(array_unique(array_column($grupos, 'sede'))));
        $this->assertStringNotContainsString('@', json_encode(config('equipos.respaldo')));

        // El entrenador que lleva 8 grupos hace que todos ellos "necesiten" a alguien.
        $mf2 = collect($grupos)->firstWhere('codigo', 'MF2');
        $this->assertGreaterThan(3, $mf2['carga_coach']);
        $this->assertGreaterThanOrEqual(40, $mf2['necesidad']);
        $this->assertSame('Lun y Mié 16:00–17:30', $mf2['horario']);
    }

    public function test_el_ranking_respeta_etapa_horario_y_protección(): void
    {
        $equipos = app(EquiposClubService::class);
        $competidor = ['Minibaloncesto' => ['puntaje' => 40, 'motivos' => []], 'Formación' => ['puntaje' => 60, 'motivos' => []], 'Competencia' => ['puntaje' => 90, 'motivos' => []]];
        $disp = ['dias' => [2, 3, 4], 'franjas' => ['noche'], 'sedes' => ['María Luisa'], 'ramas' => ['Masculino']];

        $ranking = $equipos->ranking($competidor, $disp);
        $this->assertSame('Competencia', $ranking[0]['etapa']);
        $this->assertSame('María Luisa', $ranking[0]['sede']);
        $this->assertSame(100, $ranking[0]['detalle']['horario']);

        // Un grupo de sábado en la mañana no calza con alguien que solo puede de noche.
        $sabado = collect($ranking)->firstWhere('codigo', 'U10S');
        $this->assertSame(0, $sabado['detalle']['horario']);
        $this->assertLessThanOrEqual(35, $sabado['encaje']);
        $this->assertSame('No asignar por ahora', $sabado['rol']);

        // Con alerta de protección, ninguna etapa pasa de 30.
        $mapaRiesgo = array_fill_keys(array_keys(MapaTalentoService::COLORES_DEPORTIVO), 90);
        $mapaRiesgo['Proteccion_Etica'] = 20;
        foreach ($equipos->encajePorEtapa($mapaRiesgo, 90, ['D' => 3, 'I' => 2, 'S' => 2, 'C' => 1]) as $e) {
            $this->assertLessThanOrEqual(30, $e['puntaje']);
            $this->assertContains('Alerta de protección de menores', $e['motivos']);
        }
    }

    public function test_detecta_grupos_que_se_cruzan_en_horario(): void
    {
        $g = collect(app(EquiposClubService::class)->grupos())->keyBy('codigo');

        $this->assertTrue(EquiposClubService::seCruzan($g['C0810'], $g['F0810']), 'Mar y Jue 19:00–21:00 en los dos');
        $this->assertTrue(EquiposClubService::seCruzan($g['C2011'], $g['C0810']), '17:30–19:30 pisa 19:00–21:00');
        $this->assertFalse(EquiposClubService::seCruzan($g['MF2'], $g['U10A']), '16:00–17:30 y 17:30–19:00 se tocan, no se cruzan');
        $this->assertFalse(EquiposClubService::seCruzan($g['MF2'], $g['FM2']), 'Lun/Mié contra Mar/Jue');
    }

    public function test_arquetipo_del_entrenador(): void
    {
        $mapa = array_fill_keys(array_keys(MapaTalentoService::COLORES_DEPORTIVO), 50);
        $mapa['Tactica_Juego'] = 95;
        $mapa['Planificacion_Metodo'] = 90;
        $this->assertSame('El Estratega', EquiposClubService::arquetipo($mapa)['nombre']);

        $plano = array_fill_keys(array_keys(MapaTalentoService::COLORES_DEPORTIVO), 40);
        $this->assertSame('Perfil en construcción', EquiposClubService::arquetipo($plano)['nombre']);
        $this->assertNull(EquiposClubService::arquetipo(['Azul_Comercial' => 90]));
    }

    // ── IA ──────────────────────────────────────────────────────────────────

    /** Candidato de Competencia que responde lo mejor, disponible Mar-Jue de noche. */
    private function candidatoCompetencia(): ReportePsicometrico
    {
        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Competencia')->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => $link->cargo, 'area' => $link->area, 'ruta' => 'A',
            'fecha_nacimiento' => '1990-03-03', 'ciudad' => 'Medellín',
            'disponibilidad' => ['dias' => [2, 3, 4], 'franjas' => ['tarde', 'noche'], 'sedes' => ['María Luisa'], 'etapas' => ['Competencia']],
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        $mejores = Semilla::mejores()[Bancos::COMP_SIT];
        foreach (SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get() as $s) {
            $o = $s->opciones->firstWhere('letra', $mejores[$s->orden]);
            SituacionalRespuesta::create([
                'sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s->id,
                'situacional_opcion_id' => $o->id, 'rasgo_personalidad_snapshot' => $o->rasgo_personalidad,
            ]);
        }

        return ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => 83,
            'disc_perfil_dominante' => 'D', 'disc_d' => 4, 'disc_i' => 1, 'disc_s' => 1, 'disc_c' => 2,
            'estado' => 'pending',
        ]);
    }

    /**
     * Groq simulado según lo que se le pide. En la llamada de asignación
     * responde con el primer código de la lista, uno inventado y un encaje
     * exagerado, para probar que se valida.
     */
    private function fakeGroq(array &$prompts): void
    {
        Http::fake(function ($request) use (&$prompts) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            $prompts[] = $texto;

            if (str_contains($texto, 'GRUPOS CANDIDATOS')) {
                preg_match('/GRUPOS CANDIDATOS:\n- (\S+) \|/', $texto, $m);
                $contenido = ['resumen' => 'Principal en Competencia.', 'equipos' => [
                    ['codigo' => $m[1], 'rol' => 'Entrenador principal', 'encaje' => 999, 'por_que' => 'Domina la etapa.', 'primer_objetivo' => 'Ordenar la defensa.'],
                    ['codigo' => 'INVENTADO', 'rol' => 'Entrenador principal', 'encaje' => 90, 'por_que' => 'x'],
                ], 'no_asignar' => [['codigo' => 'NO-EXISTE', 'razon' => 'x']]];
            } elseif (str_contains($texto, 'diagnosticos')) {
                $contenido = ['diagnosticos' => []];
            } elseif (str_contains($texto, 'interpretacion_mapa_talento')) {
                $contenido = ['interpretacion_mapa_talento' => 'Estratega nato.'];
            } else {
                $contenido = [
                    'ajuste_competencias' => ['Táctica: CUMPLE.', 'Dirección de partido: CUMPLE.'],   // lista donde se pidió texto
                    'recomendacion_final' => 'Se recomienda.',
                    'etapa_recomendada'   => 'Competencia — domina la táctica.',
                    'lectura_arquetipo'   => 'Lee el juego.',
                    'preguntas_entrevista'=> ['¿Cómo ajustas contra una zona?', '¿Cómo manejas un vestuario perdiendo?'],
                    'plan_induccion'      => "Semana 1: conocer al grupo\nSemana 2: sistema defensivo",
                    'alertas'             => [],
                ];
            }

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
    }

    public function test_el_informe_asigna_grupos_reales_y_valida_lo_que_dice_la_ia(): void
    {
        $this->sembrar();
        $prompts = [];
        $this->fakeGroq($prompts);
        $reporte = $this->candidatoCompetencia();

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertSame('completed', $reporte->estado);
        // La lista que devolvió la IA se guardó como texto.
        $this->assertStringContainsString("Táctica: CUMPLE.\nDirección de partido: CUMPLE.", $reporte->ajuste_competencias);

        $principal = $prompts[0];
        $this->assertStringContainsString('Club Deportivo Promesas de Antioquia', $principal);
        $this->assertStringContainsString('PROTECCIÓN DE MENORES ES EXCLUYENTE', $principal);
        $this->assertStringContainsString('Encaje por etapa', $principal);
        $this->assertStringContainsString('Eligió:', $principal);
        $this->assertStringContainsString('disponible Mar, Mié, Jue', $principal);
        $this->assertStringNotContainsString($reporte->sesion->evaluado->user->name, $principal, 'el nombre no viaja a la IA');
        foreach ($prompts as $p) {
            $this->assertStringNotContainsString('motocicleta', $p);
        }

        $extras = $reporte->extras_ia;
        $this->assertSame('Competencia — domina la táctica.', $extras['etapa_recomendada']);
        $this->assertCount(2, $extras['plan_induccion']);
        $this->assertSame([], $extras['alertas']);
        $this->assertNotEmpty($extras['arquetipo']['nombre']);
        $this->assertSame('Competencia', collect($extras['encaje_por_etapa'])->sortByDesc('puntaje')->keys()->first());

        $asig = $reporte->asignacion_equipos;
        $this->assertTrue($asig['ia']);
        $this->assertCount(1, $asig['equipos'], 'el código inventado se descarta');
        $eq = $asig['equipos'][0];
        $this->assertSame('Competencia', $eq['etapa']);
        $this->assertSame($eq['encaje_calculado'] + 10, $eq['encaje'], 'la IA solo puede mover el encaje ±10');
        $this->assertSame('Entrenador principal', $eq['rol']);
        $this->assertSame([], $asig['no_asignar']);

        // El admin ve todo en el informe y en el tablero.
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertOk()
            ->assertSee('Grupos del Club donde podría entrenar')
            ->assertSee($eq['grupo'])
            ->assertSee('Preguntas para la entrevista')
            ->assertSee('Ordenar la defensa.');
        $this->actingAs($admin)->get(route('admin.equipos', ['etapa' => 'Competencia']))
            ->assertOk()
            ->assertSee($eq['codigo'])
            ->assertSee($reporte->sesion->evaluado->user->name)
            ->assertDontSee('Minibaloncesto Mixto Grupo II');
    }

    public function test_la_ia_no_puede_esconder_la_mejor_opcion_calculada(): void
    {
        $this->sembrar();
        Http::fake(function ($request) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("
");
            if (str_contains($texto, 'GRUPOS CANDIDATOS')) {
                // Elige solo el ÚLTIMO de la lista, con su encaje tal cual.
                preg_match_all('/^- (\S+) \|/m', $texto, $m);
                $contenido = ['resumen' => 'Solo el último.', 'equipos' => [['codigo' => end($m[1]), 'rol' => 'Asistente técnico', 'por_que' => 'x']]];
            } else {
                $contenido = str_contains($texto, 'diagnosticos') ? ['diagnosticos' => []] : ['recomendacion_final' => 'Se recomienda.'];
            }

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
        $reporte = $this->candidatoCompetencia();

        app(ReporteIAService::class)->generar($reporte);
        $equipos = $reporte->fresh()->asignacion_equipos['equipos'];

        $this->assertCount(2, $equipos);
        $this->assertTrue($equipos[0]['agregado_por_calculo'] ?? false, 'la mejor calculada entra primero');
        $this->assertSame('Competencia', $equipos[0]['etapa']);
        $this->assertGreaterThanOrEqual($equipos[1]['encaje'], $equipos[0]['encaje']);
    }

    /** Groq simulado cuyo diagnóstico marca con $nivel la situación $orden. */
    private function fakeDiagnostico(int $orden, string $nivel): void
    {
        Http::fake(function ($request) use ($orden, $nivel) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            $contenido = match (true) {
                str_contains($texto, 'GRUPOS CANDIDATOS') => ['resumen' => 'x', 'equipos' => []],
                str_contains($texto, 'diagnosticos')      => ['diagnosticos' => [['orden' => $orden, 'nivel_de_alerta' => $nivel]]],
                default                                   => ['recomendacion_final' => 'x', 'puntaje_experiencia' => 90],
            };

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
    }

    public function test_la_palabra_criticos_en_una_respuesta_regular_no_topa_la_compatibilidad(): void
    {
        $this->sembrar();
        $this->fakeDiagnostico(1, 'Bajo');
        $reporte = $this->candidatoCompetencia();
        $reporte->sesion->situacionalRespuestas()->first()
            ->update(['rasgo_personalidad_snapshot' => 'Traslada la decisión; le falta mando en los momentos críticos.']);

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertGreaterThan(35, $reporte->compatibilidad);
        $this->assertArrayNotHasKey('compat_topada', $reporte->extras_ia ?? []);
    }

    public function test_una_alerta_critica_del_diagnostico_topa_la_compatibilidad(): void
    {
        $this->sembrar();
        $this->fakeDiagnostico(3, 'Crítico');
        $reporte = $this->candidatoCompetencia();

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertSame(35, $reporte->compatibilidad);
        $this->assertSame(1, $reporte->extras_ia['compat_topada']);
    }

    public function test_la_evidencia_marca_la_respuesta_de_riesgo_y_enlaza_la_alerta(): void
    {
        $this->sembrar();
        $prompts = [];
        $this->fakeGroq($prompts);
        $reporte = $this->candidatoCompetencia();
        // Cambia la situación 2 por la opción de "lo pongo igual aunque huela a alcohol".
        $r2 = $reporte->sesion->situacionalRespuestas()->whereHas('situacion', fn ($q) => $q->where('orden', 2))->first();
        $mala = $r2->situacion->opciones->first(fn ($o) => str_contains($o->rasgo_personalidad, 'bajo efectos del alcohol'));
        $r2->update(['situacional_opcion_id' => $mala->id, 'rasgo_personalidad_snapshot' => $mala->rasgo_personalidad]);

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();
        $reporte->update(['extras_ia' => array_merge($reporte->extras_ia, ['alertas' => ['Puso a jugar a un menor alcoholizado (Situación 2).']])]);

        $ev = app(\App\Services\EvidenciaReporteService::class)->construir($reporte);
        $this->assertSame(35, $reporte->compatibilidad, 'una respuesta de riesgo topa la compatibilidad');
        $this->assertSame(1, $reporte->extras_ia['compat_topada']);
        $this->assertSame(1, $ev['situaciones']['riesgo']);
        $this->assertSame(7, $ev['situaciones']['mejores']);
        $item = collect($ev['situaciones']['items'])->firstWhere('orden', 2);
        $this->assertSame('riesgo', $item['clase']);
        $this->assertLessThan(40, $ev['mapa']['Proteccion_Etica']['total']);
        $this->assertSame([2], collect($ev['mapa']['Proteccion_Etica']['partes'])->last()['situaciones']);

        $this->actingAs(User::where('role', 'admin')->first())
            ->get(route('admin.reportes.show', $reporte))
            ->assertOk()
            ->assertSee('<a href="#sit-2">2</a>', false)
            ->assertSee('id="sit-2"', false)
            ->assertSee('Revisar antes de avanzar')
            ->assertSee('Topada en 35');
    }

    public function test_si_la_ia_falla_la_asignacion_se_calcula_igual_y_no_recomendado_bloquea(): void
    {
        $this->sembrar();
        Http::fake(function ($request) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            if (str_contains($texto, 'GRUPOS CANDIDATOS')) {
                return Http::response('error', 500);
            }
            $contenido = str_contains($texto, 'diagnosticos') ? ['diagnosticos' => []]
                : (str_contains($texto, 'interpretacion_mapa_talento') ? ['interpretacion_mapa_talento' => 'x']
                : ['recomendacion_final' => 'No se recomienda — comunicación privada con un menor.', 'alertas' => ['Chat privado con un menor']]);

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
        $reporte = $this->candidatoCompetencia();

        app(ReporteIAService::class)->generar($reporte);
        $asig = $reporte->fresh()->asignacion_equipos;

        $this->assertFalse($asig['ia']);
        $this->assertTrue($asig['bloqueado']);
        $this->assertCount(3, $asig['equipos']);
        foreach ($asig['equipos'] as $e) {
            $this->assertSame('Observación (no asignar aún)', $e['rol']);
        }
        $this->assertSame(['Chat privado con un menor'], $reporte->fresh()->extras_ia['alertas']);
    }

    public function test_ante_el_limite_por_minuto_espera_lo_que_pide_groq_y_reintenta(): void
    {
        $this->sembrar();
        $llamadas = 0;
        Http::fake(function ($request) use (&$llamadas) {
            $llamadas++;
            if ($llamadas === 1) {
                return Http::response(['error' => ['message' => 'Rate limit reached ... Please try again in 7.25s.']], 429);
            }
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("
");
            $contenido = str_contains($texto, 'GRUPOS CANDIDATOS') ? ['resumen' => 'x', 'equipos' => []]
                : (str_contains($texto, 'diagnosticos') ? ['diagnosticos' => []] : ['recomendacion_final' => 'Se recomienda.']);

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
        $reporte = $this->candidatoCompetencia();

        app(ReporteIAService::class)->generar($reporte);

        $this->assertSame('completed', $reporte->fresh()->estado);
        \Illuminate\Support\Sleep::assertSleptTimes(1);
        \Illuminate\Support\Sleep::assertSequence([\Illuminate\Support\Sleep::for(7750)->milliseconds()]);
        // Tope de razonamiento: max_tokens no se infla más de 1500.
        Http::assertSent(fn ($r) => ($r->data()['max_tokens'] ?? 0) <= 3200 + 1500);
    }

    public function test_ninguna_peticion_pasa_del_limite_de_groq_aunque_el_texto_sea_largo(): void
    {
        $this->assertSame(3000, ReporteIAService::topeRespuesta('corto', 3000));
        // Texto de ~6000 tokens: el tope se encoge para que texto + tope quepa en 8000.
        $largo = str_repeat('palabra ', 2500);
        $tope = ReporteIAService::topeRespuesta($largo, 4700);
        $this->assertLessThanOrEqual(8000 - 300, (int) ceil(mb_strlen($largo) / 3.3) + $tope);
        $this->assertSame(1200, ReporteIAService::topeRespuesta(str_repeat('x', 40000), 4700), 'nunca menos de 1200');

        // En un informe real, con el tope recortado se razona en "low".
        $this->sembrar();
        $enviados = [];
        Http::fake(function ($request) use (&$enviados) {
            $enviados[] = $request->data();
            $texto = collect($request->data()['messages'])->pluck('content')->join('');
            $contenido = str_contains($texto, 'GRUPOS CANDIDATOS') ? ['equipos' => []]
                : (str_contains($texto, 'diagnosticos') ? ['diagnosticos' => []] : ['recomendacion_final' => 'Se recomienda.']);

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
        $reporte = $this->candidatoCompetencia();
        app(ReporteIAService::class)->generar($reporte);

        foreach ($enviados as $d) {
            $texto = collect($d['messages'])->pluck('content')->join('');
            $this->assertLessThanOrEqual(7700, (int) ceil(mb_strlen($texto) / 3.3) + $d['max_tokens']);
        }
        $principal = $enviados[0];
        if ($principal['max_tokens'] < 3200 + 1500) {
            $this->assertSame('low', $principal['reasoning_effort']);
        }
    }

    public function test_recargar_la_prueba_de_conocimiento_no_reinicia_el_reloj(): void
    {
        Storage::fake('local');
        $this->sembrar();
        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Formación')->firstOrFail();
        $this->withHeaders(['Accept' => 'application/json'])->post(route('evaluar.registro.store', $link->token), [
            'name' => 'Reloj Prueba', 'email' => 'reloj@ejemplo.test', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
            'cedula' => '1037111111', 'fecha_nacimiento' => '1990-01-01', 'ciudad' => 'Medellín', 'telefono' => '3001234567',
            'direccion' => 'Calle 1 # 2-3', 'acepta_terminos' => '1',
            'tipo_documento' => 'CC', 'fecha_expedicion' => '2008-02-02', 'autoriza_antecedentes' => '1',
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
            'cedula_doc' => UploadedFile::fake()->image('c.jpg', 200, 200),
            'foto' => UploadedFile::fake()->image('f.jpg', 200, 200),
        ])->assertOk();

        $this->get(route('evaluacion.fase1'))->assertOk()->assertSee('let segundos = 360;', false);
        $this->travel(130)->seconds();
        $this->get(route('evaluacion.fase1'))->assertOk()->assertSee('let segundos = 230;', false);
        $this->travel(10)->minutes();
        $this->get(route('evaluacion.fase1'))->assertOk()->assertSee('let segundos = 0;', false);
    }

    // ── Recorrido completo ──────────────────────────────────────────────────

    public function test_un_candidato_completa_la_convocatoria_de_punta_a_punta(): void
    {
        Storage::fake('local');
        $this->sembrar();
        $prompts = [];
        $this->fakeGroq($prompts);

        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria entrenadores — Minibaloncesto')->firstOrFail();

        $this->get(route('evaluar.bienvenida', $link->token))
            ->assertOk()
            ->assertSee('12 preguntas sobre reglamento', false)
            ->assertSee('8 situaciones de cancha', false);

        $this->get(route('evaluar.registro', $link->token))
            ->assertOk()
            ->assertSee('Disponibilidad y experiencia')
            ->assertSee('María Luisa');

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('evaluar.registro.store', $link->token), [
                'name' => 'Laura Gómez', 'email' => 'laura@ejemplo.test',
                'password' => 'secreta123', 'password_confirmation' => 'secreta123',
                'cedula' => '1037000000', 'fecha_nacimiento' => '1995-05-05',
                'ciudad' => 'Medellín', 'telefono' => '3001234567', 'direccion' => 'Calle 10 # 20-30',
                'acepta_terminos' => '1',
                'tipo_documento' => 'CC', 'fecha_expedicion' => '2013-06-06', 'autoriza_antecedentes' => '1',
                'disponibilidad' => ['dias' => ['1', '3'], 'franjas' => ['tarde'], 'sedes' => ['Belén'], 'etapas' => ['Minibaloncesto']],
                'cv'         => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
                'cedula_doc' => UploadedFile::fake()->image('cedula.jpg', 400, 400),
                'foto'       => UploadedFile::fake()->image('foto.jpg', 600, 600),
            ])
            ->assertOk()->assertJsonPath('redirect', route('evaluacion.inicio'));

        $evaluado = Evaluado::latest('id')->first();
        $this->assertSame(['dias' => [1, 3], 'franjas' => ['tarde'], 'sedes' => ['Belén'], 'etapas' => ['Minibaloncesto']], $evaluado->disponibilidad);

        $this->get(route('evaluacion.inicio'))->assertRedirect(route('evaluacion.fase1'));

        // Fase 1: todas bien menos una → 11/12.
        $preguntas = CognitivoPregunta::where('cuestionario_id', $link->cuestionario_cognitivo_id)->get();
        $this->get(route('evaluacion.fase1'))->assertOk()->assertSee($preguntas->first()->enunciado);
        $respuestas = $preguntas->mapWithKeys(fn ($p, $i) => [$p->id => $i === 0 ? ($p->respuesta_correcta === 'A' ? 'B' : 'A') : $p->respuesta_correcta])->all();
        $this->post(route('evaluacion.fase1.submit'), ['respuestas' => $respuestas, 'segundos_usados' => 200])
            ->assertRedirect(route('evaluacion.fase2'));

        // Fase 2: "más" = S y "menos" = D en cada bloque.
        $bloques = DiscBloque::where('cuestionario_id', $link->cuestionario_disc_id)->with('palabras')->get();
        $this->get(route('evaluacion.fase2'))->assertOk()->assertSee('Paciente');
        $disc = $bloques->mapWithKeys(fn ($b) => [$b->id => [
            'bloque_id' => $b->id,
            'mas_id'    => $b->palabras->firstWhere('eje', 'S')->id,
            'menos_id'  => $b->palabras->firstWhere('eje', 'D')->id,
        ]])->all();
        $this->post(route('evaluacion.fase2.submit'), ['disc' => $disc])->assertRedirect(route('evaluacion.fase3'));

        // Fase 3: la mejor opción en cada situación.
        $mejores = Semilla::mejores()[Bancos::MINI_SIT];
        $situaciones = SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get();
        $this->get(route('evaluacion.fase3'))->assertOk()->assertSee('baño');
        $this->post(route('evaluacion.fase3.submit'), [
            'respuestas' => $situaciones->mapWithKeys(fn ($s) => [$s->id => $s->opciones->firstWhere('letra', $mejores[$s->orden])->id])->all(),
        ])->assertRedirect(route('evaluacion.gracias'));
        $this->get(route('evaluacion.gracias'))->assertOk();

        $reporte = ReportePsicometrico::latest('id')->firstOrFail();
        $this->assertEquals(91.67, (float) $reporte->score_cognitivo);
        $this->assertSame('S', $reporte->disc_perfil_dominante);

        auth()->logout();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertOk()
            ->assertSee('Laura Gómez')
            ->assertSee('Protección de menores y ética')
            ->assertSee('Umbral del cargo: &ge; 50', false)
            ->assertSee('Encaje por etapa');

        $reporte->refresh();
        $this->assertSame('completed', $reporte->estado);

        // Evidencia: lo que respondió, y el mapa explicado da lo mismo que el guardado.
        $ev = app(\App\Services\EvidenciaReporteService::class)->construir($reporte);
        $this->assertSame(11, $ev['cognitivo']['bien']);
        $this->assertSame(1, $ev['cognitivo']['mal']);
        $this->assertSame(200, $ev['cognitivo']['segundos']);
        $this->assertSame(8, $ev['disc']['mas']['S']);
        $this->assertSame(8, $ev['disc']['menos']['D']);
        $this->assertSame(100, $ev['disc']['coherencia']);
        $this->assertSame(['con_clave' => true, 'mejores' => 8, 'mejorables' => 0, 'riesgo' => 0, 'total' => 8],
            \Illuminate\Support\Arr::except($ev['situaciones'], 'items'));
        $this->assertSame($reporte->mapa_talento, array_map(fn ($c) => $c['total'], $ev['mapa']));
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertSee('Respuestas del candidato')
            ->assertSee('Eligió esta')
            ->assertSee('Respuesta esperada')
            ->assertSee('Cómo se calculó el mapa de talento')
            ->assertSee('BLOQUE 8');

        // Minibaloncesto en Belén, lunes y miércoles de tarde: el grupo MF2 calza entero.
        $this->assertSame('Minibaloncesto', $reporte->asignacion_equipos['equipos'][0]['etapa']);
        $this->assertSame('Belén', $reporte->asignacion_equipos['equipos'][0]['sede']);
    }
}
