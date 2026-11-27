<?php

namespace Tests\Feature;

use App\Models\Antecedente;
use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Models\User;
use App\Services\AntecedentesService;
use App\Services\MapaTalentoService;
use App\Services\PerfilCargoService;
use App\Services\ReporteIAService;
use Database\Seeders\Club\Bancos;
use Database\Seeders\ClubAreasSeeder as Semilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Áreas de apoyo del Club (Administrativa, Marketing, Experiencias e
 * Ingeniería): bancos, procesos, perfiles, mapa, informe de la IA y la
 * verificación de antecedentes.
 */
class ClubAreasTest extends TestCase
{
    use RefreshDatabase;

    private const AREAS = [Semilla::ADMINISTRATIVA, Semilla::MARKETING, Semilla::EXPERIENCIAS, Semilla::INGENIERIA];

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Sleep::fake();
    }

    private function sembrar(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);

        return $admin;
    }

    private static function normal(string $t): string
    {
        return Str::lower(Str::ascii($t));
    }

    /** Todas las palabras clave de "respuesta" del mapa del Club. */
    private static function claves(): array
    {
        // 'resp' trae sus palabras en [1]; 'tema' (ética y datos) trae las de la respuesta buena en [2].
        return collect(MapaTalentoService::REGLAS_CLUB)->flatten(1)
            ->filter(fn ($r) => is_array($r) && in_array($r[0], ['resp', 'tema'], true))
            ->flatMap(fn ($r) => $r[0] === 'tema' ? $r[2] : $r[1])->map(fn ($c) => self::normal($c))->unique()->values()->all();
    }

    // ── Bancos, procesos y perfiles ────────────────────────────────────────────

    public function test_crea_los_cuestionarios_y_un_proceso_por_cargo_principal(): void
    {
        $this->sembrar();

        $total = count(Bancos::cognitivas()) + count(Bancos::discs()) + count(Bancos::situacionales());
        $this->assertSame($total, Cuestionario::where('nombre', 'like', 'Club · %')->count());

        foreach (Semilla::PROCESOS as $nombre => [$area, $cargo, $cog, $disc, $sit]) {
            $p = InviteLink::where('nombre_evaluacion', $nombre)->firstOrFail();
            $this->assertSame($area, $p->area);
            $this->assertContains($cargo, config('cargos.por_area')[$area], "{$cargo} no está en el catálogo");
            $this->assertSame($cog, $p->cuestionarioCognitivo->nombre);
            $this->assertSame($disc, $p->cuestionarioDisc->nombre);
            $this->assertSame($sit, $p->cuestionarioSituacional->nombre);
            $this->assertTrue($p->activo && $p->tiene_cognitivo && $p->tiene_disc && $p->tiene_situacional);
        }

        // Idempotente: correrlo otra vez no duplica nada.
        $this->seed(Semilla::class);
        $this->assertSame($total, Cuestionario::where('nombre', 'like', 'Club · %')->count());
        $this->assertSame(count(Semilla::PROCESOS), InviteLink::whereIn('area', self::AREAS)->count());
    }

    public function test_cada_cargo_de_las_areas_tiene_perfil_propio_del_club(): void
    {
        $perfiles = app(PerfilCargoService::class);
        foreach (self::AREAS as $area) {
            foreach (config('cargos.por_area')[$area] as $cargo) {
                $this->assertTrue($perfiles->esClub($area, $cargo), $cargo);
                $this->assertTrue($perfiles->conMenores($area, $cargo), $cargo);
                $this->assertFalse($perfiles->esDeportivo($area, $cargo), $cargo);
                $this->assertStringNotContainsString('(Club)', $perfiles->resolver($area, $cargo)['nombre'], "{$cargo} cae en el perfil genérico del área");
            }
            // Un cargo nuevo del área sin perfil propio usa el del área, no el del cliente anterior.
            $this->assertTrue($perfiles->esClub($area, 'Cargo que aún no existe'), $area);
        }

        $ctx = $perfiles->contexto(Semilla::INGENIERIA, 'Desarrollador de software');
        $this->assertStringContainsString('Club Deportivo Promesas', $ctx['organizacion']);
        $this->assertSame('la Dirección del Club', $ctx['destinatario']);
        // El área administrativa del cliente anterior sigue siendo suya.
        $this->assertSame('empresarial', $perfiles->ambito('Administrativo', 'Auxiliar administrativo'));
    }

    public function test_las_pruebas_de_conocimiento_estan_bien_armadas(): void
    {
        $this->sembrar();
        $temas = \App\Services\EvidenciaReporteService::TEMAS_CLUB + \App\Services\EvidenciaReporteService::TEMAS;

        foreach (Bancos::cognitivas() as $nombre => $preguntas) {
            $this->assertCount(12, $preguntas, $nombre);
            foreach ($preguntas as $i => [$enunciado, $correcta, $distractores, $categoria]) {
                $this->assertCount(3, $distractores, "{$nombre} #{$i}");
                $this->assertCount(4, array_unique([$correcta, ...$distractores]), "{$nombre} #{$i}: opciones repetidas");
                $this->assertArrayHasKey($categoria, $temas, "{$nombre} #{$i}: tema sin etiqueta");
            }

            $letras = CognitivoPregunta::whereHas('cuestionario', fn ($q) => $q->where('nombre', $nombre))
                ->pluck('respuesta_correcta')->countBy()->all();
            ksort($letras);
            $this->assertSame(['A' => 3, 'B' => 3, 'C' => 3, 'D' => 3], $letras, "{$nombre}: la correcta no se reparte pareja");
        }
    }

    public function test_las_situaciones_estan_bien_marcadas(): void
    {
        $this->sembrar();
        $mejores = Semilla::mejores();
        $claves = self::claves();

        foreach (array_keys(Bancos::situacionales()) as $nombre) {
            $this->assertGreaterThan(1, count(array_unique($mejores[$nombre])), "{$nombre}: la mejor siempre en la misma letra");

            $situaciones = SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', $nombre))
                ->with('opciones')->orderBy('orden')->get();
            $this->assertCount(8, $situaciones, $nombre);
            $riesgos = 0;

            foreach ($situaciones as $s) {
                $this->assertCount(4, $s->opciones);
                foreach ($s->opciones as $o) {
                    $r = self::normal($o->rasgo_personalidad);
                    $riesgo = (bool) preg_match('/riesgo critico|falta etica/', $r);
                    if ($o->letra === $mejores[$nombre][$s->orden]) {
                        $this->assertFalse($riesgo, "{$nombre} #{$s->orden}: la mejor tiene marca de riesgo");
                        $this->assertTrue(collect($claves)->contains(fn ($c) => str_contains($r, $c)), "{$nombre} #{$s->orden}: la mejor no suma en ninguna competencia");
                        continue;
                    }
                    foreach ($claves as $clave) {
                        $this->assertStringNotContainsString($clave, $r, "{$nombre} #{$s->orden}{$o->letra} suma en «{$clave}» siendo mala");
                    }
                    if ($riesgo) {
                        $riesgos++;
                        $this->assertMatchesRegularExpression('/^(riesgo critico|falta etica)/', $r, "{$nombre} #{$s->orden}{$o->letra}");
                    }
                }
            }
            $this->assertGreaterThanOrEqual(4, $riesgos, "{$nombre}: muy pocas opciones de riesgo para filtrar");
        }
    }

    // ── Mapa del Club ──────────────────────────────────────────────────────────

    /** Lecturas de las respuestas elegidas en un cuestionario. */
    private function registros(string $nombre, callable $elegir): array
    {
        return SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', $nombre))
            ->with('opciones')->orderBy('orden')->get()
            ->map(fn ($s) => $elegir($s))
            ->all();
    }

    public function test_el_mapa_del_club_premia_al_buen_candidato_y_castiga_el_riesgo(): void
    {
        $this->sembrar();
        $mapas = app(MapaTalentoService::class);
        $disc = ['D' => 2, 'I' => 2, 'S' => 2, 'C' => 2];

        foreach (Bancos::situacionales() as $nombre => $_) {
            $mejores = Semilla::mejores()[$nombre];
            $bueno = $mapas->calcular(80, $disc, Semilla::MARKETING,
                $this->registros($nombre, fn ($s) => $s->opciones->firstWhere('letra', $mejores[$s->orden])->rasgo_personalidad));
            $this->assertSame(array_keys(MapaTalentoService::COLORES_CLUB), array_keys($bueno));
            $this->assertSame(MapaTalentoService::COLORES_CLUB, MapaTalentoService::definiciones($bueno));

            // Con las mejores respuestas, ninguna competencia queda en el piso.
            foreach ($bueno as $k => $v) {
                $this->assertGreaterThanOrEqual(30, $v, "{$nombre}: {$k} = {$v} con todas las mejores respuestas");
            }

            // Las peores (riesgo si la hay) hunden la ética.
            $malo = $mapas->calcular(80, $disc, Semilla::MARKETING, $this->registros($nombre, function ($s) use ($mejores) {
                $riesgo = $s->opciones->first(fn ($o) => preg_match('/^(riesgo critico|falta etica)/', self::normal($o->rasgo_personalidad)));

                return ($riesgo ?? $s->opciones->first(fn ($o) => $o->letra !== $mejores[$s->orden]))->rasgo_personalidad;
            }));
            $this->assertLessThan(20, $malo['Etica_Datos'], $nombre);
            $this->assertGreaterThan($malo['Etica_Datos'] + 30, $bueno['Etica_Datos'], $nombre);
        }
    }

    // ── Informe de la IA ───────────────────────────────────────────────────────

    private function candidato(string $proceso, ?callable $elegir = null): ReportePsicometrico
    {
        $link = InviteLink::where('nombre_evaluacion', $proceso)->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => $link->cargo, 'area' => $link->area, 'ruta' => 'A',
            'cedula' => '1037999888', 'tipo_documento' => 'CC', 'fecha_expedicion' => '2012-03-03',
            'fecha_nacimiento' => '1994-03-03', 'ciudad' => 'Medellín',
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        $mejores = Semilla::mejores()[$link->cuestionarioSituacional->nombre];
        foreach (SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get() as $s) {
            $o = $elegir ? $elegir($s, $mejores) : $s->opciones->firstWhere('letra', $mejores[$s->orden]);
            SituacionalRespuesta::create([
                'sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s->id,
                'situacional_opcion_id' => $o->id, 'rasgo_personalidad_snapshot' => $o->rasgo_personalidad,
            ]);
        }

        return ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => 83,
            'disc_perfil_dominante' => 'C', 'disc_d' => 2, 'disc_i' => 1, 'disc_s' => 2, 'disc_c' => 3,
            'estado' => 'pending',
        ]);
    }

    private function fakeGroq(array &$prompts): void
    {
        Http::fake(function ($request) use (&$prompts) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            $prompts[] = $texto;
            $contenido = str_contains($texto, 'diagnosticos')
                ? ['diagnosticos' => []]
                : [
                    'recomendacion_final'  => 'Se recomienda con reservas.',
                    'puntaje_experiencia'  => 80,
                    'interpretacion_mapa'  => 'Fuerte en análisis; podría proyectarse a Analista de datos.',
                    'preguntas_entrevista' => ['¿Qué haces si encuentras una clave en el repositorio?', 'Cuéntame un despliegue que salió mal.'],
                    'plan_induccion'       => "Semana 1: política de datos del Club\nSemana 2: flujo de despliegue",
                    'alertas'              => ['Revisar su manejo de credenciales (Situación 2).'],
                ];

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
    }

    public function test_el_informe_del_club_trae_entrevista_induccion_y_alertas_sin_grupos(): void
    {
        $admin = $this->sembrar();
        $prompts = [];
        $this->fakeGroq($prompts);
        $reporte = $this->candidato('Convocatoria — Desarrollador de software');

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertSame('completed', $reporte->estado);
        $this->assertNull($reporte->asignacion_equipos, 'las áreas del Club no van a grupos de cancha');
        $this->assertCount(2, $reporte->extras_ia['preguntas_entrevista']);
        $this->assertSame(['Semana 1: política de datos del Club', 'Semana 2: flujo de despliegue'], $reporte->extras_ia['plan_induccion']);
        $this->assertArrayNotHasKey('arquetipo', $reporte->extras_ia);
        $this->assertSame(array_keys(MapaTalentoService::COLORES_CLUB), array_keys($reporte->mapa_talento));
        $this->assertStringContainsString('Fuerte en análisis', $reporte->interpretacion_mapa);

        $principal = collect($prompts)->first(fn ($p) => str_contains($p, 'preguntas_entrevista'));
        $this->assertStringContainsString('Club Deportivo Promesas', $principal);
        $this->assertStringContainsString('Competencias del Club (0-100)', $principal);
        $this->assertStringNotContainsString('motocicletas', $principal);
        $this->assertStringNotContainsString('GRUPOS CANDIDATOS', collect($prompts)->join("\n"));

        $html = $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))->assertOk()->getContent();
        $this->assertStringContainsString('Alertas para la Dirección del Club', $html);
        $this->assertStringContainsString('Preguntas para la entrevista', $html);
        $this->assertStringContainsString('Ética, datos y protección de menores', $html);
        $this->assertStringNotContainsString('Perfil del entrenador', $html);
        $this->assertStringContainsString('0 de 5 fuentes verificadas', $html);
    }

    public function test_una_respuesta_de_riesgo_topa_la_compatibilidad_en_las_areas_del_club(): void
    {
        $this->sembrar();
        $prompts = [];
        $this->fakeGroq($prompts);
        $reporte = $this->candidato('Convocatoria — Community manager', function ($s, $mejores) {
            // Situación 1: publica fotos de niños sin permiso.
            return $s->orden === 1
                ? $s->opciones->first(fn ($o) => str_starts_with($o->rasgo_personalidad, 'Riesgo crítico'))
                : $s->opciones->firstWhere('letra', $mejores[$s->orden]);
        });

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertSame(35, $reporte->compatibilidad);
        $this->assertSame(1, $reporte->extras_ia['compat_topada']);
    }

    // ── Antecedentes ───────────────────────────────────────────────────────────

    public function test_el_registro_pide_documento_y_autorizacion_de_antecedentes(): void
    {
        Storage::fake('local');
        $this->sembrar();
        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria — Asesor de experiencias')->firstOrFail();
        $datos = [
            'name' => 'Ana Ríos', 'email' => 'ana@ejemplo.test', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
            'tipo_documento' => 'CC', 'cedula' => '1037222333', 'fecha_expedicion' => '2014-07-07',
            'fecha_nacimiento' => '1996-02-02', 'ciudad' => 'Medellín', 'telefono' => '3001234567',
            'direccion' => 'Calle 5 # 6-7', 'acepta_terminos' => '1',
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
            'cedula_doc' => UploadedFile::fake()->image('c.jpg', 200, 200),
            'foto' => UploadedFile::fake()->image('f.jpg', 200, 200),
        ];

        $this->withHeaders(['Accept' => 'application/json'])->post(route('evaluar.registro.store', $link->token), $datos)
            ->assertStatus(422)->assertJsonValidationErrors(['autoriza_antecedentes']);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('evaluar.registro.store', $link->token), $datos + ['autoriza_antecedentes' => '1'])
            ->assertOk();

        $e = Evaluado::where('cedula', '1037222333')->firstOrFail();
        $this->assertTrue($e->autoriza_antecedentes);
        $this->assertNotNull($e->antecedentes_autorizados_at);
        $this->assertSame('CC', $e->tipo_documento);
        $this->assertSame('2014-07-07', $e->fecha_expedicion->toDateString());
    }

    public function test_el_pasaporte_acepta_letras_y_la_cedula_no(): void
    {
        Storage::fake('local');
        $this->sembrar();
        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria — Analista de datos')->firstOrFail();
        $base = [
            'name' => 'Luca Bianchi', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
            'fecha_expedicion' => '2019-01-01', 'fecha_nacimiento' => '1990-02-02', 'ciudad' => 'Medellín',
            'telefono' => '3001234567', 'direccion' => 'Calle 5 # 6-7', 'acepta_terminos' => '1', 'autoriza_antecedentes' => '1',
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
            'cedula_doc' => UploadedFile::fake()->image('c.jpg', 200, 200),
            'foto' => UploadedFile::fake()->image('f.jpg', 200, 200),
        ];

        $this->withHeaders(['Accept' => 'application/json'])->post(route('evaluar.registro.store', $link->token),
            $base + ['email' => 'l1@ejemplo.test', 'tipo_documento' => 'CC', 'cedula' => 'YA1234567'])
            ->assertStatus(422)->assertJsonValidationErrors(['cedula']);

        $this->withHeaders(['Accept' => 'application/json'])->post(route('evaluar.registro.store', $link->token),
            $base + ['email' => 'l2@ejemplo.test', 'tipo_documento' => 'PA', 'cedula' => 'ya1234567'])
            ->assertOk();
        $this->assertSame('YA1234567', Evaluado::where('tipo_documento', 'PA')->value('cedula'));
    }

    public function test_sin_autorizacion_no_se_registran_antecedentes_y_en_papel_si(): void
    {
        $admin = $this->sembrar();
        $evaluado = $this->candidato('Convocatoria — Auxiliar administrativo')->sesion->evaluado;
        $this->assertFalse($evaluado->autoriza_antecedentes);

        $this->actingAs($admin)
            ->post(route('admin.antecedentes.guardar', [$evaluado, 'policia']), ['estado' => 'sin_registro'])
            ->assertSessionHas('error');
        $this->assertSame(0, Antecedente::count());

        $this->actingAs($admin)->post(route('admin.antecedentes.autorizar', $evaluado), [])->assertSessionHasErrors('confirmo');
        $this->actingAs($admin)->post(route('admin.antecedentes.autorizar', $evaluado), ['confirmo' => '1'])->assertSessionHas('success');
        $evaluado->refresh();
        $this->assertTrue($evaluado->autoriza_antecedentes);
        $this->assertStringContainsString('En papel', $evaluado->antecedentes_autorizacion_origen);

        $this->actingAs($admin)
            ->post(route('admin.antecedentes.guardar', [$evaluado, 'policia']), ['estado' => 'sin_registro'])
            ->assertSessionHas('success');
        $this->assertSame('sin_registro', Antecedente::where('fuente', 'policia')->value('estado'));
    }

    public function test_registrar_antecedentes_con_certificado_y_hallazgos(): void
    {
        Storage::fake('local');
        $admin = $this->sembrar();
        $evaluado = $this->candidato('Convocatoria — Recepción y atención')->sesion->evaluado;
        $evaluado->update(['autoriza_antecedentes' => true, 'antecedentes_autorizados_at' => now()]);

        // Una fuente que no existe.
        $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, 'interpol']), ['estado' => 'sin_registro'])->assertNotFound();

        // Hallazgo sin explicar: no se acepta.
        $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, 'procuraduria']), ['estado' => 'con_registro'])
            ->assertSessionHasErrors('observacion_procuraduria');

        foreach (['policia', 'contraloria', 'redam'] as $f) {
            $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, $f]), [
                'estado' => 'sin_registro',
                'soporte' => UploadedFile::fake()->create("{$f}.pdf", 40, 'application/pdf'),
            ])->assertSessionHas('success');
        }
        $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, 'procuraduria']), [
            'estado' => 'con_registro', 'observacion' => 'Sanción disciplinaria de 2019, ya cumplida.',
        ])->assertSessionHas('success');

        $srv = app(AntecedentesService::class);
        $r = $srv->resumen($evaluado);
        $this->assertSame(4, $r['verificadas']);
        $this->assertFalse($r['completo']);
        $this->assertFalse($r['excluyente']);
        $this->assertSame(['procuraduria'], array_column($r['hallazgos'], 'fuente'));

        $a = Antecedente::where('fuente', 'policia')->first();
        $this->assertSame($admin->id, $a->verificado_por);
        Storage::disk('local')->assertExists($a->soporte_path);
        $this->actingAs($admin)->get(route('admin.antecedentes.soporte', [$evaluado, 'policia']))->assertOk();
        $this->actingAs($admin)->get(route('admin.antecedentes.soporte', [$evaluado, 'procuraduria']))->assertNotFound();

        // Delitos sexuales contra menores: excluyente, y se ve en el informe.
        $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, 'delitos_sexuales']), [
            'estado' => 'con_registro', 'observacion' => 'Aparece inhabilitado.',
        ]);
        $r = $srv->resumen($evaluado->fresh());
        $this->assertTrue($r['completo']);
        $this->assertTrue($r['excluyente']);

        $reporte = $evaluado->sesiones()->first()->reporte;
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))->assertOk()
            ->assertSee('no contratable en el Club');
        $this->actingAs($admin)->get(route('admin.evaluados.show', $evaluado))->assertOk()
            ->assertSee('Verificación de antecedentes')
            ->assertSee('5 de 5')
            ->assertSee('https://inhabilidades.policia.gov.co:8080/', false);

        // Un candidato no puede ver ni tocar antecedentes.
        $this->actingAs($evaluado->user)->get(route('admin.antecedentes.soporte', [$evaluado, 'policia']))->assertForbidden();
    }

    public function test_las_fuentes_cubren_las_cinco_consultas_pedidas(): void
    {
        $fuentes = AntecedentesService::fuentes();
        $this->assertSame(['delitos_sexuales', 'policia', 'procuraduria', 'contraloria', 'redam'], array_keys($fuentes));
        foreach ($fuentes as $clave => $f) {
            $this->assertStringStartsWith('https://', $f['url'], $clave);
            $this->assertContains($f['quien'], ['club', 'candidato'], $clave);
        }
        $this->assertTrue($fuentes['delitos_sexuales']['excluyente']);
        $this->assertSame('candidato', $fuentes['redam']['quien']);
    }
}
