<?php

namespace Tests\Feature;

use App\Models\Cuestionario;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Models\User;
use App\Services\ReporteIAService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReporteIATest extends TestCase
{
    use RefreshDatabase;

    private function reporteFinanciero(): ReportePsicometrico
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $link = InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48),
            'cargo' => 'Analista financiero', 'area' => 'Financiero', 'ruta' => 'A',
            'max_uses' => 5, 'activo' => true,
        ]);
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => 'Analista financiero', 'area' => 'Financiero', 'ruta' => 'A',
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);

        return ReportePsicometrico::create([
            'sesion_evaluacion_id'  => $sesion->id,
            'score_cognitivo'       => 42,
            'disc_perfil_dominante' => 'I',
            'disc_d' => 2, 'disc_i' => 6, 'disc_s' => 3, 'disc_c' => 1,
            'estado' => 'pending',
        ]);
    }

    public function test_el_prompt_incluye_el_perfil_de_competencias_del_cargo(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'ajuste_competencias' => 'Razonamiento numérico: NO CUMPLE — cognitivo 42/100 bajo el umbral (65).',
                    'aptitud_cargo'       => 'Brecha frente al cargo Analista financiero.',
                    'recomendacion_final' => 'No se recomienda.',
                ])]]],
            ], 200),
        ]);

        $reporte = $this->reporteFinanciero();
        app(ReporteIAService::class)->generar($reporte);

        // El cuerpo enviado a Groq debe contener las competencias del perfil financiero.
        Http::assertSent(function ($request) {
            $contenido = collect($request->data()['messages'] ?? [])->pluck('content')->join("\n");
            return str_contains($contenido, 'Razonamiento numérico')
                && str_contains($contenido, 'Umbral cognitivo esperado: 65/100')
                && str_contains($contenido, 'PERFIL REQUERIDO DEL CARGO');
        });

        $reporte->refresh();
        $this->assertSame('completed', $reporte->estado);
        $this->assertStringContainsString('NO CUMPLE', $reporte->ajuste_competencias);
        // El mapa de talento se calcula siempre (determinístico), aunque no haya situaciones.
        $this->assertIsArray($reporte->mapa_talento);
        // La compatibilidad con el cargo se calcula siempre (0-100).
        $this->assertNotNull($reporte->compatibilidad);
        $this->assertGreaterThanOrEqual(0, $reporte->compatibilidad);
        $this->assertLessThanOrEqual(100, $reporte->compatibilidad);
    }

    public function test_genera_diagnosticos_situacionales_con_microlearning(): void
    {
        // 1ª llamada: informe principal. 2ª llamada: diagnósticos por situación.
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode([
                'ajuste_competencias' => 'x', 'recomendacion_final' => 'y',
            ])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode([
                'diagnosticos' => [[
                    'orden' => 1,
                    'diagnostico_conductual' => 'Compromete la integridad contable.',
                    'nivel_de_alerta' => 'Crítico',
                    'ruta_capacitacion_recomendada' => [
                        'nombre_modulo' => 'Ética y control interno',
                        'objetivo_aprendizaje' => 'Integridad documental',
                        'duracion_estimada' => '20 minutos',
                    ],
                ]],
            ])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode([
                'interpretacion_mapa_talento' => 'Talento oculto en liderazgo.',
            ])]]]], 200);

        $reporte = $this->reporteFinanciero();
        $sesion = $reporte->sesion;
        $sit = SituacionalSituacion::create(['orden' => 1, 'enunciado' => 'Descuadre contable']);
        $op = SituacionalOpcion::create([
            'situacional_situacion_id' => $sit->id, 'letra' => 'D',
            'texto' => 'Borro el registro', 'rasgo_personalidad' => 'Falta Ética Grave',
        ]);
        SituacionalRespuesta::create([
            'sesion_evaluacion_id' => $sesion->id,
            'situacional_situacion_id' => $sit->id,
            'situacional_opcion_id' => $op->id,
            'rasgo_personalidad_snapshot' => 'Falta Ética Grave',
        ]);

        app(ReporteIAService::class)->generar($reporte);

        $reporte->refresh();
        $this->assertSame('completed', $reporte->estado);
        $this->assertIsArray($reporte->diagnosticos_situacionales);
        $this->assertSame('Crítico', $reporte->diagnosticos_situacionales[0]['nivel_de_alerta']);
        $this->assertSame('Ética y control interno', $reporte->diagnosticos_situacionales[0]['ruta_capacitacion_recomendada']['nombre_modulo']);

        // Pilar 4: mapa de talento (8 colores) + interpretación
        $this->assertIsArray($reporte->mapa_talento);
        $this->assertCount(8, $reporte->mapa_talento);
        $this->assertSame('Talento oculto en liderazgo.', $reporte->interpretacion_mapa);
    }

    public function test_perfil_general_modo_descubrimiento(): void
    {
        // Prueba General (situacional con colores): solo 2 llamadas → informe + perfil general.
        // El diagnóstico situacional y la interpretación de mapa se omiten (no aplican a la Prueba General).
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode(['recomendacion_final' => 'y'])]]]], 200)
            ->push(['choices' => [['message' => ['content' => 'Rol que más encaja: Analista Financiero. Proyección recomendada (SÍ): Financiera.']]]], 200);

        $reporte = $this->reporteFinanciero();
        $sesion = $reporte->sesion;
        $sit = SituacionalSituacion::create(['orden' => 1, 'enunciado' => 'Caso general']);
        $op = SituacionalOpcion::create([
            'situacional_situacion_id' => $sit->id, 'letra' => 'A',
            'texto' => 'Analizo con modelos financieros', 'rasgo_personalidad' => 'Analítico',
            'color' => 'Azul', 'rol_sugerido' => 'Analista de Inversiones',
        ]);
        SituacionalRespuesta::create([
            'sesion_evaluacion_id' => $sesion->id,
            'situacional_situacion_id' => $sit->id,
            'situacional_opcion_id' => $op->id,
            'rasgo_personalidad_snapshot' => 'Analítico',
        ]);

        app(ReporteIAService::class)->generar($reporte);

        $reporte->refresh();
        $this->assertStringContainsString('Analista Financiero', $reporte->perfil_general);
        $this->assertIsArray($reporte->colores_perfil);
        $this->assertSame(100, $reporte->colores_perfil['Azul']);
    }

    public function test_afinidad_se_calcula_por_disponibilidad(): void
    {
        // Verde está disponible en 2 situaciones (máx=2) y el candidato lo elige 1 vez → 50%.
        // Prueba General: 2 llamadas (informe + perfil general).
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode(['recomendacion_final' => 'y'])]]]], 200)
            ->push(['choices' => [['message' => ['content' => 'Rol que más encaja: Auditor.']]]], 200);

        $admin = User::factory()->create(['role' => 'admin']);
        $cuest = Cuestionario::create(['nombre' => 'PG afinidad', 'tipo' => 'situacional', 'activo' => true]);
        $s1 = SituacionalSituacion::create(['cuestionario_id' => $cuest->id, 'orden' => 1, 'enunciado' => 'S1']);
        $o1 = SituacionalOpcion::create(['situacional_situacion_id' => $s1->id, 'letra' => 'A', 'texto' => 'x', 'rasgo_personalidad' => 'r', 'color' => 'Verde', 'rol_sugerido' => 'Auditor']);
        $s2 = SituacionalSituacion::create(['cuestionario_id' => $cuest->id, 'orden' => 2, 'enunciado' => 'S2']);
        SituacionalOpcion::create(['situacional_situacion_id' => $s2->id, 'letra' => 'A', 'texto' => 'y', 'rasgo_personalidad' => 'r', 'color' => 'Verde', 'rol_sugerido' => 'Auditor']);

        $link = InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48), 'cargo' => 'X', 'area' => 'Producción', 'ruta' => 'A',
            'max_uses' => 5, 'activo' => true, 'tiene_situacional' => true, 'cuestionario_situacional_id' => $cuest->id,
        ]);
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create(['user_id' => $persona->id, 'invite_link_id' => $link->id, 'cargo' => 'X', 'area' => 'Producción', 'ruta' => 'A']);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        SituacionalRespuesta::create(['sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s1->id, 'situacional_opcion_id' => $o1->id, 'rasgo_personalidad_snapshot' => 'r']);
        $reporte = ReportePsicometrico::create(['sesion_evaluacion_id' => $sesion->id, 'estado' => 'pending', 'score_cognitivo' => 50]);

        app(ReporteIAService::class)->generar($reporte);

        $reporte->refresh();
        $this->assertSame(50, $reporte->colores_perfil['Verde']);
    }

    public function test_movilidad_interna_para_empleado_activo(): void
    {
        // Prueba General interna: 3 llamadas → informe, perfil general, movilidad interna.
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode(['recomendacion_final' => 'y'])]]]], 200)
            ->push(['choices' => [['message' => ['content' => 'Rol: Analista.']]]], 200)
            ->push(['choices' => [['message' => ['content' => 'Plan de Sucesión: talento de alto potencial.']]]], 200);

        $admin = User::factory()->create(['role' => 'admin']);
        $cuest = Cuestionario::create(['nombre' => 'PG interno', 'tipo' => 'situacional', 'activo' => true]);
        $s1 = SituacionalSituacion::create(['cuestionario_id' => $cuest->id, 'orden' => 1, 'enunciado' => 'S1']);
        $o1 = SituacionalOpcion::create(['situacional_situacion_id' => $s1->id, 'letra' => 'A', 'texto' => 'x', 'rasgo_personalidad' => 'r', 'color' => 'Azul', 'rol_sugerido' => 'Analista']);

        $link = InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48), 'cargo' => 'X', 'area' => 'Producción', 'ruta' => 'A',
            'max_uses' => 5, 'activo' => true, 'tiene_situacional' => true, 'es_interno' => true,
            'cuestionario_situacional_id' => $cuest->id,
        ]);
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id, 'cargo' => 'X', 'area' => 'Producción', 'ruta' => 'A',
            'desempeno_kpi' => 85,
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        SituacionalRespuesta::create(['sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s1->id, 'situacional_opcion_id' => $o1->id, 'rasgo_personalidad_snapshot' => 'r']);
        $reporte = ReportePsicometrico::create(['sesion_evaluacion_id' => $sesion->id, 'estado' => 'pending', 'score_cognitivo' => 50]);

        app(ReporteIAService::class)->generar($reporte);

        $reporte->refresh();
        $this->assertStringContainsString('Sucesión', $reporte->movilidad_interna);
        // Desempeño 85 × 0.5 + Afinidad 100 × 0.5 = 93 (Azul: 1 elegido / 1 disponible).
        $this->assertSame(93, $reporte->compatibilidad_interna);
    }

    public function test_marca_failed_si_groq_responde_error(): void
    {
        \Illuminate\Support\Sleep::fake(); // los reintentos no duermen de verdad en el test
        Http::fake(['api.groq.com/*' => Http::response('error', 500)]);

        $reporte = $this->reporteFinanciero();
        app(ReporteIAService::class)->generar($reporte);

        $this->assertSame('failed', $reporte->fresh()->estado);
    }
}
