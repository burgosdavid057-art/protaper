<?php

namespace Tests\Feature;

use App\Models\CognitivoPregunta;
use App\Models\CognitivoRespuesta;
use App\Models\CognitivoSesion;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Models\User;
use App\Services\NivelConocimientoService as Nivel;
use App\Services\PerfilCargoService;
use App\Services\ReporteIAService;
use Database\Seeders\ClubAreasSeeder as Semilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Prueba de nivel del practicante de desarrollo: el informe no selecciona, dice
 * en qué nivel llega (por tema, calculado) y qué enseñarle (IA).
 */
class NivelPracticanteTest extends TestCase
{
    use RefreshDatabase;

    private const PROCESO = 'Nivel — Practicante de desarrollo';

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Sleep::fake();
    }

    /**
     * Practicante que acierta todo menos los temas de $falla y elige la mejor
     * respuesta en todas las situaciones salvo las de $situaciones (orden => 'riesgo'|'otra').
     */
    private function practicante(array $falla = [], array $situaciones = []): ReportePsicometrico
    {
        $link = InviteLink::where('nombre_evaluacion', self::PROCESO)->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => $link->cargo, 'area' => $link->area, 'ruta' => 'A',
            'cedula' => '1037000111', 'tipo_documento' => 'CC', 'fecha_expedicion' => '2020-03-03',
            'fecha_nacimiento' => '2003-03-03', 'ciudad' => 'Medellín',
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);

        $cs = CognitivoSesion::create(['sesion_evaluacion_id' => $sesion->id, 'segundos_usados' => 300, 'tiempo_agotado' => false]);
        $bien = 0;
        $preguntas = CognitivoPregunta::where('cuestionario_id', $link->cuestionario_cognitivo_id)->get();
        foreach ($preguntas as $p) {
            $ok = ! in_array($p->categoria, $falla, true);
            $bien += (int) $ok;
            $dada = $ok ? $p->respuesta_correcta : collect(['A', 'B', 'C', 'D'])->first(fn ($l) => $l !== $p->respuesta_correcta);
            CognitivoRespuesta::create(['cognitivo_sesion_id' => $cs->id, 'cognitivo_pregunta_id' => $p->id,
                'respuesta_dada' => $dada, 'es_correcta' => $ok]);
        }

        $mejores = Semilla::mejores()[$link->cuestionarioSituacional->nombre];
        foreach (SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get() as $s) {
            $o = match ($situaciones[$s->orden] ?? null) {
                'riesgo' => $s->opciones->first(fn ($o) => preg_match('/^(Riesgo crítico|Falta ética)/u', $o->rasgo_personalidad)),
                'otra'   => $s->opciones->first(fn ($o) => $o->letra !== $mejores[$s->orden] && ! preg_match('/^(Riesgo crítico|Falta ética)/u', $o->rasgo_personalidad)),
                default  => $s->opciones->firstWhere('letra', $mejores[$s->orden]),
            };
            SituacionalRespuesta::create([
                'sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s->id,
                'situacional_opcion_id' => $o->id, 'rasgo_personalidad_snapshot' => $o->rasgo_personalidad,
            ]);
        }

        return ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => round($bien / $preguntas->count() * 100),
            'disc_perfil_dominante' => 'C', 'disc_d' => 1, 'disc_i' => 2, 'disc_s' => 2, 'disc_c' => 3,
            'estado' => 'pending',
        ]);
    }

    private function fakeIA(array &$prompts): void
    {
        Http::fake(function ($request) use (&$prompts) {
            $texto = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            $prompts[] = $texto;
            $contenido = str_contains($texto, 'diagnosticos')
                ? ['diagnosticos' => []]
                : [
                    'recomendacion_final' => 'Nivel Intermedio. Por dónde empezar: SQL.',
                    'lectura_nivel'       => 'Llega con buena base de programación y flojo en SQL (preguntas 5 y 6).',
                    'domina'              => ['Comparación estricta en PHP (pregunta 1)'],
                    'que_mejorar'         => [
                        ['tema' => 'Agrupar en SQL: WHERE vs HAVING', 'por_que' => 'Falló las preguntas 5 y 6; y la Situación 3.', 'como_ensenarle' => 'Que arme el reporte de cartera por sede sobre la copia anonimizada.'],
                        'Transacciones',
                    ],
                    'plan_aprendizaje'    => "Semana 1: reglas de datos y de producción\nSemana 2: SQL con GROUP BY",
                    'tareas_primer_mes'   => ['Arreglar textos del portal en una rama'],
                    'alertas'             => [],
                    // Si se colara el informe de selección, no debe verse.
                    'preguntas_entrevista' => ['No debería salir'],
                ];

            return Http::response(['choices' => [['message' => ['content' => json_encode($contenido)]]]], 200);
        });
    }

    public function test_los_niveles_tienen_cortes_claros(): void
    {
        $this->assertSame(Nivel::INICIAL, Nivel::nivelDe(49));
        $this->assertSame(Nivel::INTERMEDIO, Nivel::nivelDe(50));
        $this->assertSame(Nivel::INTERMEDIO, Nivel::nivelDe(79));
        $this->assertSame(Nivel::AVANZADO, Nivel::nivelDe(80));
        $this->assertSame('riesgo', Nivel::clasificarRespuesta('Riesgo crítico: expone datos', 'B', 'A'));
        $this->assertSame('adecuada', Nivel::clasificarRespuesta('Pide ayuda con claridad', 'A', 'A'));
        $this->assertSame('mejorable', Nivel::clasificarRespuesta('Lo resuelve solo', 'C', 'A'));
    }

    public function test_solo_el_practicante_mide_por_nivel(): void
    {
        $perfiles = app(PerfilCargoService::class);
        $this->assertTrue($perfiles->midePorNivel(Semilla::INGENIERIA, 'Practicante de desarrollo de software'));
        $this->assertFalse($perfiles->midePorNivel(Semilla::INGENIERIA, 'Desarrollador de software'));
    }

    public function test_el_informe_del_practicante_trae_nivel_por_tema_y_que_ensenarle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);
        $prompts = [];
        $this->fakeIA($prompts);
        $reporte = $this->practicante(['bases_datos'], [3 => 'otra']);

        app(ReporteIAService::class)->generar($reporte);
        $reporte->refresh();
        $this->assertSame('completed', $reporte->estado);

        $n = $reporte->extras_ia['nivel'];
        // 9 de 12 en conocimiento (75) y 7 de 8 en criterio (7.5/8 = 94): 0.7·75 + 0.3·94 = 81.
        $this->assertSame(75, $n['general']['conocimiento']);
        $this->assertSame(Nivel::AVANZADO, $n['general']['nivel']);
        // Lo más flojo primero: es por donde se empieza a enseñar.
        $this->assertSame('bases_datos', $n['temas'][0]['clave']);
        $this->assertSame(Nivel::INICIAL, $n['temas'][0]['nivel']);
        $this->assertCount(3, $n['temas'][0]['fallos']);
        $this->assertSame([3], $n['criterio']['mejorable_en']);

        $this->assertSame('Agrupar en SQL: WHERE vs HAVING', $reporte->extras_ia['que_mejorar'][0]['tema']);
        $this->assertSame(['tema' => 'Transacciones', 'por_que' => null, 'como_ensenarle' => null], $reporte->extras_ia['que_mejorar'][1]);
        $this->assertSame(['Semana 1: reglas de datos y de producción', 'Semana 2: SQL con GROUP BY'], $reporte->extras_ia['plan_aprendizaje']);
        $this->assertArrayNotHasKey('preguntas_entrevista', $reporte->extras_ia);

        $principal = collect($prompts)->first(fn ($p) => str_contains($p, 'que_mejorar'));
        $this->assertStringContainsString('NIVEL CALCULADO', $principal);
        $this->assertStringContainsString('NO SELECCIONA NI DESCARTA', $principal);
        $this->assertStringContainsString('Falló la pregunta', $principal);

        $html = $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))->assertOk()->getContent();
        $this->assertStringContainsString('Informe de nivel', $html);
        $this->assertStringContainsString('Nivel con que llega', $html);
        $this->assertStringContainsString('Qué mejorar y cómo enseñarle', $html);
        $this->assertStringContainsString('Plan del primer mes', $html);
        $this->assertStringContainsString('Por dónde empezar', $html);
        $this->assertStringContainsString('<a href="#sit-3">3</a>', $html);
        $this->assertStringNotContainsString('Compatibilidad con el cargo', $html);
        $this->assertStringNotContainsString('Preguntas para la entrevista', $html);
        $this->assertStringNotContainsString('Recomendación final', $html);
    }

    public function test_una_respuesta_de_riesgo_no_deja_llegar_a_avanzado(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);
        $prompts = [];
        $this->fakeIA($prompts);
        $reporte = $this->practicante([], [1 => 'riesgo']);

        app(ReporteIAService::class)->generar($reporte);
        $n = $reporte->refresh()->extras_ia['nivel'];

        $this->assertSame(100, $n['general']['conocimiento']);
        $this->assertSame(Nivel::INTERMEDIO, $n['general']['nivel']);
        $this->assertTrue($n['general']['topado_por_riesgo']);
        $this->assertSame([1], $n['criterio']['riesgo_en']);
    }

    public function test_los_demas_cargos_del_club_siguen_con_el_informe_de_seleccion(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->seed(Semilla::class);
        $prompts = [];
        $this->fakeIA($prompts);
        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria — Desarrollador de software')->firstOrFail();
        $reporte = $this->practicante();
        $reporte->sesion->evaluado->update(['invite_link_id' => $link->id, 'cargo' => $link->cargo]);

        app(ReporteIAService::class)->generar($reporte->fresh());

        $this->assertArrayNotHasKey('nivel', $reporte->refresh()->extras_ia ?? []);
        $this->assertStringNotContainsString('NIVEL CALCULADO', collect($prompts)->join("\n"));
    }
}
