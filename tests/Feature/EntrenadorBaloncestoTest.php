<?php

namespace Tests\Feature;

use App\Models\Cuestionario;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Models\User;
use App\Services\MapaTalentoService;
use App\Services\PerfilCargoService;
use App\Services\ReporteIAService;
use Database\Seeders\EntrenadorBaloncestoSeeder as Semilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Convocatoria de entrenadores de baloncesto del Club Promesas: cuestionarios,
 * procesos, perfil del cargo, mapa deportivo y el prompt que recibe la IA.
 */
class EntrenadorBaloncestoTest extends TestCase
{
    use RefreshDatabase;

    private function sembrar(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);
    }

    public function test_crea_los_tres_cuestionarios_y_un_proceso_por_etapa(): void
    {
        $this->sembrar();

        $cognitiva = Cuestionario::where('nombre', Semilla::COGNITIVA)->first();
        $this->assertSame(12, $cognitiva->itemsCount());
        // La respuesta correcta no puede concentrarse en una letra.
        $letras = $cognitiva->preguntasCognitivo->countBy('respuesta_correcta')->all();
        $this->assertSame(['A' => 3, 'B' => 3, 'C' => 3, 'D' => 3], collect($letras)->sortKeys()->all());
        // Y la letra marcada apunta a una opción que existe.
        foreach ($cognitiva->preguntasCognitivo as $p) {
            $this->assertNotEmpty($p->{'opcion_' . strtolower($p->respuesta_correcta)});
        }
        $this->assertSame(8, Cuestionario::where('nombre', Semilla::DISC)->first()->itemsCount());
        $this->assertSame(8, Cuestionario::where('nombre', Semilla::SITUACIONAL)->first()->itemsCount());

        $procesos = InviteLink::where('area', Semilla::AREA)->get();
        $this->assertCount(3, $procesos);
        foreach ($procesos as $p) {
            $this->assertTrue($p->isValid());
            $this->assertSame(['cognitivo', 'disc', 'situacional'], $p->fasesHabilitadas());
            // El cargo del proceso existe en el catálogo del formulario.
            $this->assertContains($p->cargo, config('cargos.por_area')[Semilla::AREA]);
        }
    }

    public function test_es_idempotente(): void
    {
        $this->sembrar();
        $this->seed(Semilla::class);

        $this->assertSame(3, Cuestionario::where('nombre', 'like', 'Entrenador de Baloncesto%')->count());
        $this->assertSame(3, InviteLink::where('area', Semilla::AREA)->count());
    }

    public function test_cada_cargo_de_la_convocatoria_tiene_perfil_deportivo(): void
    {
        $perfiles = app(PerfilCargoService::class);

        foreach (config('cargos.por_area')[Semilla::AREA] as $cargo) {
            $this->assertTrue($perfiles->esDeportivo(Semilla::AREA, $cargo), $cargo);
            $this->assertNotSame('Deportiva (baloncesto)', $perfiles->resolver(Semilla::AREA, $cargo)['nombre'], "{$cargo} cae al perfil genérico del área");
        }

        $this->assertSame(65, $perfiles->resolver(Semilla::AREA, 'Entrenador de baloncesto — Competencia')['cognitivo_min']);
        $this->assertFalse($perfiles->esDeportivo('Financiero', 'Analista financiero'));
    }

    /** Respuestas A = las buenas; se arma el mapa con sus registros. */
    private function registros(callable $elegir): array
    {
        return SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', Semilla::SITUACIONAL))
            ->with('opciones')->orderBy('orden')->get()
            ->map(fn ($s) => $s->opciones->firstWhere('letra', $elegir($s->orden))->rasgo_personalidad)
            ->all();
    }

    public function test_el_mapa_deportivo_distingue_al_buen_candidato_del_riesgoso(): void
    {
        $this->sembrar();
        $mapas = app(MapaTalentoService::class);
        $disc = ['D' => 2, 'I' => 2, 'S' => 2, 'C' => 2];

        $bueno = $mapas->calcular(75, $disc, Semilla::AREA, $this->registros(fn () => 'A'));
        $this->assertSame(array_keys(MapaTalentoService::COLORES_DEPORTIVO), array_keys($bueno));
        foreach ($bueno as $competencia => $pct) {
            $this->assertGreaterThanOrEqual(55, $pct, "{$competencia} del candidato ideal");
        }

        // Situación 3: sigue el chat secreto con el menor. Todo lo demás, bien.
        $riesgoso = $mapas->calcular(75, $disc, Semilla::AREA, $this->registros(fn ($orden) => $orden === 3 ? 'B' : 'A'));
        $this->assertLessThan(40, $riesgoso['Proteccion_Etica']);
        $this->assertLessThan($bueno['Proteccion_Etica'], $riesgoso['Proteccion_Etica']);

        // Un informe viejo, de empresa, sigue mostrando sus propias etiquetas.
        $empresa = $mapas->calcular(75, $disc, 'Financiero', []);
        $this->assertSame(MapaTalentoService::COLORES, MapaTalentoService::definiciones($empresa));
        $this->assertSame(MapaTalentoService::COLORES_DEPORTIVO, MapaTalentoService::definiciones($bueno));
    }

    public function test_las_opciones_de_riesgo_disparan_la_alerta_critica(): void
    {
        $this->sembrar();

        $opciones = SituacionalSituacion::whereHas('cuestionario', fn ($q) => $q->where('nombre', Semilla::SITUACIONAL))
            ->with('opciones')->get()->flatMap->opciones;

        // Ninguna respuesta buena lleva marca de riesgo, y hay al menos 4 de riesgo.
        $this->assertTrue($opciones->where('letra', 'A')->every(fn ($o) => ! preg_match('/riesgo cr[ií]tico|falta [ée]tica/iu', $o->rasgo_personalidad)));
        $this->assertGreaterThanOrEqual(4, $opciones->filter(fn ($o) => preg_match('/^(riesgo cr[ií]tico|falta [ée]tica)/iu', $o->rasgo_personalidad))->count());
        // Modo "test de cargo": sin colores.
        $this->assertTrue($opciones->every(fn ($o) => empty($o->color)));
    }

    /**
     * El recorrido del candidato de punta a punta por HTTP: bienvenida → registro
     * con archivos → las 3 fases con los cuestionarios de entrenador → gracias →
     * informe (IA simulada) visible para el admin con el mapa deportivo.
     */
    public function test_un_candidato_completa_la_convocatoria_de_punta_a_punta(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->sembrar();
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'ajuste_competencias' => 'Autocontrol emocional en partido: CUMPLE.',
            'recomendacion_final' => 'Se recomienda.',
            'diagnosticos'        => [],
            'interpretacion_mapa_talento' => 'Perfil formativo.',
        ])]]]], 200)]);

        $link = InviteLink::where('cargo', 'Entrenador de baloncesto — Formación')->firstOrFail();

        $this->get(route('evaluar.bienvenida', $link->token))
            ->assertOk()
            ->assertSee('12 preguntas sobre reglamento', false)
            ->assertSee('8 situaciones de cancha', false);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('evaluar.registro.store', $link->token), [
                'name' => 'Laura Gómez', 'email' => 'laura@ejemplo.test',
                'password' => 'secreta123', 'password_confirmation' => 'secreta123',
                'cedula' => '1037000000', 'fecha_nacimiento' => '1995-05-05',
                'ciudad' => 'Medellín', 'telefono' => '3001234567', 'direccion' => 'Calle 10 # 20-30',
                'acepta_terminos' => '1',
                'cv'         => \Illuminate\Http\UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
                'cedula_doc' => \Illuminate\Http\UploadedFile::fake()->image('cedula.jpg', 400, 400),
                'foto'       => \Illuminate\Http\UploadedFile::fake()->image('foto.jpg', 600, 600),
            ])
            ->assertOk()->assertJsonPath('redirect', route('evaluacion.inicio'));

        $this->get(route('evaluacion.inicio'))->assertRedirect(route('evaluacion.fase1'));

        // Fase 1: todas bien menos una → 11/12.
        $preguntas = \App\Models\CognitivoPregunta::where('cuestionario_id', $link->cuestionario_cognitivo_id)->get();
        $this->get(route('evaluacion.fase1'))->assertOk()->assertSee($preguntas->first()->enunciado);
        $respuestas = $preguntas->mapWithKeys(fn ($p, $i) => [$p->id => $i === 0 ? ($p->respuesta_correcta === 'A' ? 'B' : 'A') : $p->respuesta_correcta])->all();
        $this->post(route('evaluacion.fase1.submit'), ['respuestas' => $respuestas, 'segundos_usados' => 200])
            ->assertRedirect(route('evaluacion.fase2'));

        // Fase 2: "más" = la palabra S y "menos" = la D en cada bloque.
        $bloques = \App\Models\DiscBloque::where('cuestionario_id', $link->cuestionario_disc_id)->with('palabras')->get();
        $this->get(route('evaluacion.fase2'))->assertOk()->assertSee('Paciente');
        $disc = $bloques->mapWithKeys(fn ($b) => [$b->id => [
            'bloque_id' => $b->id,
            'mas_id'    => $b->palabras->firstWhere('eje', 'S')->id,
            'menos_id'  => $b->palabras->firstWhere('eje', 'D')->id,
        ]])->all();
        $this->post(route('evaluacion.fase2.submit'), ['disc' => $disc])->assertRedirect(route('evaluacion.fase3'));

        // Fase 3: todas A.
        $situaciones = SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get();
        $this->get(route('evaluacion.fase3'))->assertOk()->assertSee('WhatsApp');
        $this->post(route('evaluacion.fase3.submit'), [
            'respuestas' => $situaciones->mapWithKeys(fn ($s) => [$s->id => $s->opciones->firstWhere('letra', 'A')->id])->all(),
        ])->assertRedirect(route('evaluacion.gracias'));
        $this->get(route('evaluacion.gracias'))->assertOk();

        $reporte = ReportePsicometrico::latest('id')->firstOrFail();
        $this->assertEquals(91.67, (float) $reporte->score_cognitivo);
        $this->assertSame('S', $reporte->disc_perfil_dominante);

        // El admin abre el informe: si quedó pendiente, el controlador lo genera ahí.
        auth()->logout();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertOk()
            ->assertSee('Laura Gómez')
            ->assertSee('Protección de menores y ética')
            ->assertSee('Umbral del cargo: &ge; 55', false)
            ->assertSee('8 de 8');

        $this->assertSame('completed', $reporte->fresh()->estado);
    }

    public function test_la_ia_recibe_el_contexto_del_club_y_no_el_de_la_fabrica(): void
    {
        $this->sembrar();
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode([
                'ajuste_competencias' => 'Protección de menores: CUMPLE.',
                'recomendacion_final' => 'Se recomienda.',
            ])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode(['diagnosticos' => []])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode([
                'interpretacion_mapa_talento' => 'Perfil formativo.',
            ])]]]], 200);

        $link = InviteLink::where('cargo', 'Entrenador de baloncesto — Formación')->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => $link->cargo, 'area' => $link->area, 'ruta' => 'A',
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        foreach (SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get() as $s) {
            $a = $s->opciones->firstWhere('letra', 'A');
            SituacionalRespuesta::create([
                'sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s->id,
                'situacional_opcion_id' => $a->id, 'rasgo_personalidad_snapshot' => $a->rasgo_personalidad,
            ]);
        }
        $reporte = ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => 75,
            'disc_perfil_dominante' => 'S', 'disc_d' => 1, 'disc_i' => 2, 'disc_s' => 4, 'disc_c' => 1,
            'estado' => 'pending',
        ]);

        app(ReporteIAService::class)->generar($reporte);

        $prompts = [];
        Http::assertSent(function ($request) use (&$prompts) {
            $prompts[] = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            return true;
        });
        $principal = $prompts[0];
        $this->assertStringContainsString('Club Deportivo Promesas de Antioquia', $principal);
        $this->assertStringContainsString('PROTECCIÓN DE MENORES ES EXCLUYENTE', $principal);
        $this->assertStringContainsString('Entrenador de Formación', $principal);
        $this->assertStringContainsString('la Dirección Deportiva del Club', $principal);
        foreach ($prompts as $p) {
            $this->assertStringNotContainsString('motocicleta', $p);
            $this->assertStringNotContainsString('ProTaper', $p);
        }
        // La interpretación del mapa recibe etiquetas legibles, no claves internas.
        $this->assertStringContainsString('Pedagogía y formación', $prompts[2]);

        $reporte->refresh();
        $this->assertSame('completed', $reporte->estado);
        $this->assertArrayHasKey('Proteccion_Etica', $reporte->mapa_talento);
    }
}
