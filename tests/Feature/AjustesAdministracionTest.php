<?php

namespace Tests\Feature;

use App\Models\Antecedente;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Database\Seeders\EntrenadorBaloncestoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ajustes que pidió Administración el 25-nov-2026 antes de la aplicación de
 * diciembre (correo de Administración, 11 puntos). Cada bloque dice su número.
 */
class AjustesAdministracionTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    /** El administrador y los procesos de entrenadores sembrados (una sola vez por prueba). */
    private function admin(): User
    {
        if (! $this->admin) {
            $this->admin = User::factory()->create(['role' => 'admin']);
            $this->seed(EntrenadorBaloncestoSeeder::class);
        }

        return $this->admin;
    }

    /** Un candidato con informe listo, propuesto para el grupo MF2 del respaldo. */
    private function candidato(string $nombre = 'Ana Prueba'): ReportePsicometrico
    {
        $this->admin();
        $link = InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado', 'name' => $nombre]);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id, 'cargo' => 'Entrenador de baloncesto — Minibaloncesto',
            'area' => 'Deportiva — Baloncesto', 'ruta' => 'A', 'cedula' => '1037999888',
            'tipo_documento' => 'CC', 'fecha_expedicion' => '2012-03-03', 'fecha_nacimiento' => '1994-03-03',
            'ciudad' => 'Medellín', 'cv_path' => "docs/{$persona->id}/cv.pdf", 'foto_path' => "docs/{$persona->id}/foto.jpg",
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);

        return ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => 80,
            'disc_perfil_dominante' => 'S', 'disc_d' => 1, 'disc_i' => 2, 'disc_s' => 4, 'disc_c' => 1,
            'estado' => 'completed', 'generado_at' => now(), 'compatibilidad' => 70,
            'asignacion_equipos' => self::asignacion(),
        ]);
    }

    /** Lo que guarda ReporteIAService::asignarEquipos(): un grupo del respaldo. */
    private static function asignacion(): array
    {
        return [
            'resumen' => 'Encaja en Minibaloncesto mixto.', 'ia' => true, 'fuente' => 'respaldo', 'bloqueado' => false,
            'equipos' => [[
                'codigo' => 'MF2', 'grupo' => 'Minibaloncesto Mixto Grupo II (2014-2015)', 'rol' => 'Entrenador principal',
                'etapa' => 'Minibaloncesto', 'rama' => 'Mixto', 'edades' => '11-12 años', 'sede' => 'Belén', 'horario' => 'Lun-Mié 4 pm',
                'encaje' => 80, 'encaje_calculado' => 80, 'motivo' => 'Perfil formativo.',
                'detalle' => ['etapa' => 90, 'horario' => 80, 'necesidad' => 70],
            ]],
        ];
    }

    // ── 2. Mensaje fijo y advertencia del DISC ────────────────────────────────

    public function test_el_informe_dice_que_es_un_insumo_y_advierte_sobre_el_disc(): void
    {
        $reporte = $this->candidato();

        $html = $this->actingAs($this->admin())->get(route('admin.reportes.show', $reporte))->assertOk()->getContent();

        $this->assertStringContainsString('El resultado es un insumo, no una decisión.', $html);
        $this->assertStringContainsString('por sí solo no sirve para declarar a alguien apto o no apto', $html);
    }

    // ── 3. Pesos, tope y mínimos editables ────────────────────────────────────

    public function test_administracion_cambia_pesos_tope_y_minimos_desde_ajustes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.ajustes'))->assertOk()
            ->assertSee('Ajustes de la compatibilidad')->assertSee('Entrenador de Minibaloncesto');

        // Los pesos tienen que sumar 100.
        $this->post(route('admin.ajustes.guardar'), [
            'pesos' => ['cognitivo' => 50, 'experiencia' => 30, 'situacional' => 30], 'tope' => 35,
        ])->assertSessionHasErrors('pesos');
        $this->assertSame(\App\Support\Compatibilidad::PESOS_DEFECTO, \App\Support\Compatibilidad::pesos());

        $this->post(route('admin.ajustes.guardar'), [
            'pesos' => ['cognitivo' => 50, 'experiencia' => 30, 'situacional' => 20], 'tope' => 30,
            'minimos' => ['entrenador de baloncesto - minibaloncesto' => 70],
        ])->assertRedirect(route('admin.ajustes'));

        $this->assertSame(['cognitivo' => 50, 'experiencia' => 30, 'situacional' => 20], \App\Support\Compatibilidad::pesos());
        $this->assertSame(30, \App\Support\Compatibilidad::tope());
        $perfil = app(\App\Services\PerfilCargoService::class)->resolver('Deportiva — Baloncesto', 'Entrenador de baloncesto — Minibaloncesto');
        $this->assertSame(70, $perfil['cognitivo_min']);
    }

    public function test_el_informe_usa_los_pesos_y_el_tope_guardados_y_dice_cuales(): void
    {
        \Illuminate\Support\Sleep::fake();
        $admin = $this->admin();
        $this->seed(\Database\Seeders\ClubAreasSeeder::class);
        \App\Models\Ajuste::guardar('compatibilidad.pesos', ['cognitivo' => 60, 'experiencia' => 20, 'situacional' => 20]);
        \App\Models\Ajuste::guardar('compatibilidad.tope_riesgo', 30);

        $link = InviteLink::where('nombre_evaluacion', 'Convocatoria — Community manager')->firstOrFail();
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id, 'cargo' => $link->cargo, 'area' => $link->area,
            'ruta' => 'A', 'cedula' => '1037999888', 'tipo_documento' => 'CC', 'fecha_expedicion' => '2012-03-03',
            'fecha_nacimiento' => '1994-03-03', 'ciudad' => 'Medellín',
        ]);
        $sesion = SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'completada']);
        foreach (\App\Models\SituacionalSituacion::where('cuestionario_id', $link->cuestionario_situacional_id)->with('opciones')->get() as $s) {
            // Situación 1 con la respuesta de riesgo crítico; las demás, cualquiera sin riesgo.
            $o = $s->orden === 1
                ? $s->opciones->first(fn ($o) => str_starts_with($o->rasgo_personalidad, 'Riesgo crítico'))
                : $s->opciones->first(fn ($o) => ! preg_match('/riesgo|falta/i', $o->rasgo_personalidad));
            \App\Models\SituacionalRespuesta::create([
                'sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $s->id,
                'situacional_opcion_id' => $o->id, 'rasgo_personalidad_snapshot' => $o->rasgo_personalidad,
            ]);
        }
        $reporte = ReportePsicometrico::create([
            'sesion_evaluacion_id' => $sesion->id, 'score_cognitivo' => 95,
            'disc_perfil_dominante' => 'C', 'disc_d' => 2, 'disc_i' => 1, 'disc_s' => 2, 'disc_c' => 3, 'estado' => 'pending',
        ]);
        \Illuminate\Support\Facades\Http::fake(fn () => \Illuminate\Support\Facades\Http::response(['choices' => [['message' => ['content' => json_encode([
            'recomendacion_final' => 'Se recomienda con reservas.', 'puntaje_experiencia' => 90, 'diagnosticos' => [],
        ])]]]]));

        app(\App\Services\ReporteIAService::class)->generar($reporte);
        $reporte->refresh();

        $this->assertSame(30, $reporte->compatibilidad, 'topada en el tope guardado, no en 35');
        $this->assertSame(['cognitivo' => 60, 'experiencia' => 20, 'situacional' => 20], $reporte->extras_ia['compat_pesos']);
        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertSee('Topada en 30')->assertSee('conocimiento 60 %, experiencia 20 %, situaciones 20 %');
    }

    // ── 4. Protección de menores calculada con las respuestas ─────────────────

    public function test_proteccion_de_menores_sale_de_las_respuestas_y_no_de_una_base_fija(): void
    {
        $opciones = [
            1 => 'Protección de menores: activa el protocolo | Riesgo crítico: chat privado con el menor | Evasión | Llama a los padres',
            2 => 'Protección de menores: nunca a solas | Riesgo crítico: queda a solas | Improvisa | Delega sin avisar',
            3 => 'Pedagogía con niños | Prioriza el resultado | Evita el conflicto | Trato defensivo',
        ];
        $bien  = [1 => 'Protección de menores: activa el protocolo', 2 => 'Protección de menores: nunca a solas', 3 => 'Pedagogía con niños'];
        $medio = [1 => 'Evasión ante una posible situación de riesgo de un menor', 2 => 'Protección de menores: nunca a solas', 3 => 'Pedagogía con niños'];
        $riesgo = [1 => 'Riesgo crítico: chat privado con el menor', 2 => 'Protección de menores: nunca a solas', 3 => 'Pedagogía con niños'];

        $p = fn (array $resp, array $disc) => \App\Services\MapaTalentoService::explicarDeportivo(70, $disc, $resp, $opciones)['Proteccion_Etica'];

        $this->assertSame(100, $p($bien, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0])['total'], 'las dos de protección bien resueltas');
        $this->assertSame(50, $p($medio, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0])['total'], 'una de dos');
        $this->assertLessThan(10, $p($riesgo, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0])['total'], 'una respuesta de riesgo hunde el puntaje');

        // El DISC ya no lo mueve, y no hay «Base de 60».
        $this->assertSame($p($medio, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 8])['total'], $p($medio, ['D' => 8, 'I' => 0, 'S' => 0, 'C' => 0])['total']);
        $this->assertStringNotContainsString('Base de 60', collect($p($bien, ['D' => 1, 'I' => 1, 'S' => 1, 'C' => 1])['partes'])->pluck('texto')->join(' '));
    }

    // ── 5. Fecha del cálculo de grupos y recálculo con los de hoy ─────────────

    public function test_el_informe_dice_de_que_fecha_son_los_grupos_y_se_pueden_recalcular(): void
    {
        $admin = $this->admin();
        $reporte = $this->candidato();
        $viejos = self::asignacion() + ['calculado' => '2026-09-25T15:00:00+00:00'];
        $reporte->update([
            'asignacion_equipos' => $viejos,
            'extras_ia' => ['encaje_por_etapa' => [
                'Minibaloncesto' => ['puntaje' => 85, 'motivos' => []],
                'Formación'      => ['puntaje' => 60, 'motivos' => []],
                'Competencia'    => ['puntaje' => 40, 'motivos' => []],
            ]],
        ]);

        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertOk()->assertSee('Calculado el')->assertSee('25/09/2026')->assertSee('Recalcular con los grupos de hoy');

        // La IA elige el primero de la lista que recibe.
        \Illuminate\Support\Facades\Http::fake(function ($request) {
            preg_match('/^- (\S+) \|/m', collect($request->data()['messages'])->pluck('content')->join("\n"), $m);

            return \Illuminate\Support\Facades\Http::response(['choices' => [['message' => ['content' => json_encode([
                'resumen' => 'Recalculado hoy.', 'equipos' => [['codigo' => $m[1] ?? 'X', 'rol' => 'Entrenador principal', 'encaje' => 80, 'por_que' => 'Encaja.', 'primer_objetivo' => 'Conocer al grupo.']], 'no_asignar' => [],
            ])]]]]);
        });

        $this->post(route('admin.reportes.equipos', $reporte))->assertRedirect()->assertSessionHas('success');

        $nueva = $reporte->fresh()->asignacion_equipos;
        $this->assertSame('Recalculado hoy.', $nueva['resumen']);
        $this->assertSame(now()->toDateString(), \Illuminate\Support\Carbon::parse($nueva['calculado'])->toDateString());
        $this->get(route('admin.reportes.show', $reporte))->assertSee(now()->timezone('America/Bogota')->format('d/m/Y'));
    }

    // ── 6. Ruta B: informe de desarrollo para la persona ──────────────────────

    public function test_la_ruta_b_tiene_un_informe_de_desarrollo_sin_lo_que_es_de_seleccion(): void
    {
        $admin = $this->admin();
        $reporte = $this->candidato('Nora Colaboradora');
        $reporte->sesion->evaluado->update(['ruta' => 'B']);
        $reporte->update([
            'fortalezas' => 'Organiza bien la semana del grupo.',
            'areas_desarrollo' => 'Delegar más en el asistente.',
            'recomendacion_final' => 'Se recomienda con reservas.',
            'diagnosticos_situacionales' => [['orden' => 1, 'nivel_de_alerta' => 'Medio', 'diagnostico_conductual' => 'x',
                'ruta_capacitacion_recomendada' => ['nombre_modulo' => 'Delegar sin perder el control', 'objetivo_aprendizaje' => 'Repartir tareas', 'duracion_estimada' => '20 minutos']]],
        ]);

        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))
            ->assertSee('Colaborador actual (Ruta B)')->assertSee(route('admin.reportes.desarrollo', $reporte));

        $html = $this->get(route('admin.reportes.desarrollo', $reporte))->assertOk()->getContent();
        $this->assertStringContainsString('Informe de desarrollo', $html);
        $this->assertStringContainsString('Organiza bien la semana del grupo.', $html);
        $this->assertStringContainsString('Delegar sin perder el control', $html);
        $this->assertStringContainsString('no una calificación ni una decisión', $html);
        foreach (['Compatibilidad con el cargo', 'Se recomienda con reservas', 'Antecedentes', 'Grupos del Club'] as $deSeleccion) {
            $this->assertStringNotContainsString($deSeleccion, $html);
        }
    }

    // ── 7. Prueba de conocimiento: guardar al marcar y tiempo por proceso ─────

    /** Un candidato con la prueba de conocimiento recién abierta. */
    private function candidatoEnFase1(?int $minutos = null): array
    {
        $this->admin();
        $link = InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail();
        $link->update(['minutos_cognitivo' => $minutos]);
        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id, 'cargo' => $link->cargo, 'area' => $link->area,
            'ruta' => 'A', 'cedula' => '1037111222', 'tipo_documento' => 'CC', 'fecha_expedicion' => '2012-03-03',
            'fecha_nacimiento' => '1994-03-03', 'ciudad' => 'Medellín',
        ]);
        SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'pendiente']);
        $preguntas = \App\Models\CognitivoPregunta::where('cuestionario_id', $link->cuestionario_cognitivo_id)->orderBy('orden')->get();

        return [$persona, $preguntas];
    }

    public function test_cada_proceso_define_el_tiempo_de_la_prueba_de_conocimiento(): void
    {
        [$persona] = $this->candidatoEnFase1(10);
        $this->actingAs($persona)->get(route('evaluacion.fase1'))->assertOk()->assertSee('10:00')->assertSee('const TOTAL = 600', false);

        [$otra] = $this->candidatoEnFase1(null);
        $this->actingAs($otra)->get(route('evaluacion.fase1'))->assertOk()->assertSee('06:00');

        // Se configura en el formulario del proceso.
        $link = InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail();
        $this->actingAs($this->admin())->put(route('admin.invites.update', $link), [
            'cargo' => $link->cargo, 'area' => $link->area, 'ruta' => 'A', 'nombre_evaluacion' => $link->nombre_evaluacion,
            'cuestionario_cognitivo_id' => $link->cuestionario_cognitivo_id, 'cuestionario_disc_id' => $link->cuestionario_disc_id,
            'cuestionario_situacional_id' => $link->cuestionario_situacional_id, 'minutos_cognitivo' => 8,
            'max_uses' => 100,
        ])->assertSessionHasNoErrors();
        $this->assertSame(8, (int) $link->fresh()->minutos_cognitivo);
    }

    public function test_cada_respuesta_se_guarda_al_marcarla_y_no_se_pierde(): void
    {
        [$persona, $preguntas] = $this->candidatoEnFase1();
        [$p1, $p2] = [$preguntas[0], $preguntas[1]];
        $this->actingAs($persona)->get(route('evaluacion.fase1'))->assertOk();

        $this->postJson(route('evaluacion.fase1.respuesta'), ['pregunta_id' => $p1->id, 'respuesta' => 'B'])->assertOk();
        $this->postJson(route('evaluacion.fase1.respuesta'), ['pregunta_id' => $p1->id, 'respuesta' => $p1->respuesta_correcta])->assertOk();
        $this->postJson(route('evaluacion.fase1.respuesta'), ['pregunta_id' => $p2->id, 'respuesta' => 'Z'])->assertStatus(422);

        $this->assertSame(1, \App\Models\CognitivoRespuesta::count(), 'cambiar de opción no duplica');

        // Al recargar, lo marcado sigue marcado.
        $html = $this->get(route('evaluacion.fase1'))->getContent();
        $this->assertMatchesRegularExpression('/name="respuestas\[' . $p1->id . '\]" value="' . $p1->respuesta_correcta . '"[^>]*checked/', $html);

        // El envío final cuenta lo guardado aunque el formulario no lo traiga (se cayó la página).
        $this->post(route('evaluacion.fase1.submit'), ['respuestas' => [$p2->id => $p2->respuesta_correcta], 'segundos_usados' => 100]);
        $cog = \App\Models\CognitivoSesion::first();
        $this->assertSame(2, (int) $cog->correctas);
        $this->assertSame(2, \App\Models\CognitivoRespuesta::count());
    }

    public function test_pasado_el_tiempo_ya_no_se_guardan_respuestas(): void
    {
        [$persona, $preguntas] = $this->candidatoEnFase1(5);
        $this->actingAs($persona)->get(route('evaluacion.fase1'))->assertOk();

        $this->travel(5)->minutes();
        $this->travel(30)->seconds();
        $this->postJson(route('evaluacion.fase1.respuesta'), ['pregunta_id' => $preguntas[0]->id, 'respuesta' => 'A'])->assertStatus(409);
    }

    // ── 8. Recuperar la contraseña por correo (candidatos) ────────────────────

    public function test_un_candidato_recupera_su_contrasena_por_correo_en_espanol(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $persona = User::factory()->create(['role' => 'evaluado', 'email' => 'candidata@correo.com']);

        $this->get(route('login'))->assertSee('¿Olvidaste tu contraseña?');
        $this->post(route('password.email'), ['email' => 'candidata@correo.com'])->assertSessionHas('status');

        $token = null;
        \Illuminate\Support\Facades\Notification::assertSentTo($persona, \Illuminate\Auth\Notifications\ResetPassword::class,
            function ($aviso) use ($persona, &$token) {
                $token = $aviso->token;
                $correo = $aviso->toMail($persona);
                $this->assertSame('Restablecer tu contraseña', $correo->subject);
                $this->assertStringContainsString('Evaluación de Talento del Club Promesas', implode(' ', $correo->introLines));

                return true;
            });

        $this->post(route('password.store'), [
            'token' => $token, 'email' => 'candidata@correo.com', 'password' => 'NuevaClave2026', 'password_confirmation' => 'NuevaClave2026',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NuevaClave2026', $persona->fresh()->password));
    }

    // ── 9. Antecedentes: vencen al año y se repiten con historial ─────────────

    public function test_una_consulta_de_mas_de_un_anio_vence_y_el_personal_aparece_por_renovar(): void
    {
        $admin = $this->admin();
        $reporte = $this->candidato('Carlos Antiguo');
        $evaluado = $reporte->sesion->evaluado;
        $evaluado->update(['ruta' => 'B', 'autoriza_antecedentes' => true]);
        foreach (array_keys(\App\Services\AntecedentesService::fuentes()) as $fuente) {
            Antecedente::create(['evaluado_id' => $evaluado->id, 'fuente' => $fuente, 'estado' => 'sin_registro', 'verificado_at' => now()->subMonths(13)]);
        }

        $resumen = app(\App\Services\AntecedentesService::class)->resumen($evaluado);
        $this->assertCount(5, $resumen['vencidas']);
        $this->assertFalse($resumen['completo']);

        $this->actingAs($admin)->get(route('admin.reportes.show', $reporte))->assertSee('Antecedentes por renovar');
        $this->get(route('admin.antecedentes.vigencia'))->assertOk()->assertSee('Carlos Antiguo');
        $this->get(route('admin.evaluados.show', $evaluado))->assertSee('Vencida')->assertSee('Hay que repetir');
    }

    public function test_repetir_la_consulta_guarda_la_anterior_en_el_historial_con_su_certificado(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $evaluado = $this->candidato()->sesion->evaluado;
        $evaluado->update(['autoriza_antecedentes' => true]);
        Storage::disk('local')->put('antecedentes/viejo.pdf', 'certificado 2025');
        Antecedente::create(['evaluado_id' => $evaluado->id, 'fuente' => 'policia', 'estado' => 'sin_registro',
            'soporte_path' => 'antecedentes/viejo.pdf', 'verificado_at' => now()->subYear()->subDay(), 'verificado_por' => $admin->id]);

        $this->actingAs($admin)->post(route('admin.antecedentes.guardar', [$evaluado, 'policia']), [
            'estado' => 'sin_registro', 'soporte' => \Illuminate\Http\UploadedFile::fake()->create('nuevo.pdf', 10, 'application/pdf'),
        ])->assertRedirect();

        $a = Antecedente::where('evaluado_id', $evaluado->id)->where('fuente', 'policia')->first();
        $this->assertCount(1, $a->historial);
        $this->assertSame('antecedentes/viejo.pdf', $a->historial[0]['soporte_path']);
        $this->assertNotSame('antecedentes/viejo.pdf', $a->soporte_path);
        $this->assertTrue($a->verificado_at->isToday());
        $this->assertFalse($a->vencida());
        Storage::disk('local')->assertExists('antecedentes/viejo.pdf');
        $this->get(route('admin.antecedentes.soporte', [$evaluado, 'policia', 'anterior' => 0]))->assertOk();

        // Corregir el mismo día no es una consulta nueva: no crece el historial.
        $this->post(route('admin.antecedentes.guardar', [$evaluado, 'policia']), ['estado' => 'sin_registro', 'observacion' => 'Corregido']);
        $this->assertCount(1, $a->fresh()->historial);
    }

    // ── 11. Diseñador: portafolio obligatorio y prueba práctica ───────────────

    public function test_el_proceso_que_pide_portafolio_no_deja_registrarse_sin_el(): void
    {
        $this->admin();
        $link = InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail();

        $this->postJson(route('evaluar.registro.store', $link->token), [])->assertStatus(422)->assertJsonMissingValidationErrors('portafolio_url');
        $this->get(route('evaluar.registro', $link->token))->assertDontSee('Enlace a tu portafolio');

        $link->update(['pide_portafolio' => true]);
        $this->postJson(route('evaluar.registro.store', $link->token), [])->assertJsonValidationErrors('portafolio_url');
        $this->postJson(route('evaluar.registro.store', $link->token), ['portafolio_url' => 'no-es-un-enlace'])->assertJsonValidationErrors('portafolio_url');
        $this->get(route('evaluar.registro', $link->token))->assertSee('Enlace a tu portafolio');
    }

    public function test_el_club_registra_la_prueba_practica_y_sale_en_el_informe(): void
    {
        $admin = $this->admin();
        $reporte = $this->candidato();
        $evaluado = $reporte->sesion->evaluado;
        $evaluado->inviteLink->update(['tiene_prueba_practica' => true]);
        $evaluado->update(['portafolio_url' => 'https://www.behance.net/ana-prueba']);

        $this->actingAs($admin)->get(route('admin.evaluados.show', $evaluado))->assertSee('Portafolio y prueba práctica')->assertSee('behance.net/ana-prueba');
        $this->post(route('admin.evaluados.prueba_practica', $evaluado), ['resultado' => 'con_ajustes', 'puntaje' => 78, 'observacion' => 'Buen brief, tipografía floja.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(78, $evaluado->fresh()->prueba_practica['puntaje']);
        $this->get(route('admin.reportes.show', $reporte))->assertSee('aprobada con ajustes · 78/100')->assertSee('Ver portafolio');
    }

    public function test_el_proceso_del_disenador_queda_pidiendo_portafolio_y_prueba_practica(): void
    {
        $this->admin();
        $this->seed(\Database\Seeders\ClubAreasSeeder::class);
        $link = InviteLink::where('cargo', 'Diseñador gráfico y audiovisual')->firstOrFail();
        // En producción lo marca la migración; aquí se repite su paso de datos.
        \Illuminate\Support\Facades\DB::table('invite_links')->where('cargo', 'Diseñador gráfico y audiovisual')
            ->update(['pide_portafolio' => true, 'tiene_prueba_practica' => true]);

        $this->assertTrue($link->fresh()->pide_portafolio);
        $this->assertTrue($link->fresh()->tiene_prueba_practica);
        $this->assertStringContainsString('Marketing', $link->cuestionarioDisc->nombre, 'reutiliza el DISC de Marketing');
    }

    // ── 10. Registros de prueba ───────────────────────────────────────────────

    public function test_un_registro_marcado_como_prueba_sale_del_tablero_de_equipos(): void
    {
        $admin = $this->admin();
        $evaluado = $this->candidato('Ana Prueba')->sesion->evaluado;

        $this->actingAs($admin)->get(route('admin.equipos'))->assertOk()->assertSee('Ana Prueba');

        $this->post(route('admin.evaluados.prueba', $evaluado), ['es_prueba' => 1])->assertRedirect();
        $this->assertTrue($evaluado->fresh()->es_prueba);
        $this->get(route('admin.equipos'))->assertOk()->assertDontSee('Ana Prueba');
        $this->get(route('admin.evaluados'))->assertSee('Prueba');

        $this->post(route('admin.evaluados.prueba', $evaluado), ['es_prueba' => 0]);
        $this->get(route('admin.equipos'))->assertSee('Ana Prueba');
    }

    public function test_solo_se_borra_un_registro_marcado_como_prueba_y_se_va_con_todo(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $reporte = $this->candidato();
        $evaluado = $reporte->sesion->evaluado;
        $persona = $evaluado->user;
        Storage::disk('local')->put($evaluado->cv_path, 'pdf');
        Storage::disk('local')->put($evaluado->foto_path, 'jpg');
        Antecedente::create(['evaluado_id' => $evaluado->id, 'fuente' => 'policia', 'estado' => 'sin_registro', 'soporte_path' => "antecedentes/{$evaluado->id}/policia.pdf"]);
        Storage::disk('local')->put("antecedentes/{$evaluado->id}/policia.pdf", 'pdf');

        // Sin la marca no se borra.
        $this->actingAs($admin)->delete(route('admin.evaluados.destroy', $evaluado))->assertSessionHas('error');
        $this->assertNotNull($evaluado->fresh());

        $evaluado->update(['es_prueba' => true]);
        $this->delete(route('admin.evaluados.destroy', $evaluado))->assertRedirect(route('admin.evaluados'));

        $this->assertNull(Evaluado::find($evaluado->id));
        $this->assertNull(ReportePsicometrico::find($reporte->id));
        $this->assertSame(0, Antecedente::where('evaluado_id', $evaluado->id)->count());
        $this->assertNull(User::find($persona->id), 'la cuenta del candidato se va con su último registro');
        Storage::disk('local')->assertMissing($evaluado->cv_path);
        Storage::disk('local')->assertMissing("antecedentes/{$evaluado->id}/policia.pdf");
        $this->assertNotNull($admin->fresh(), 'nunca se borra una cuenta de administración');
    }

    // ── 1. Importar / exportar y versiones de cuestionarios ───────────────────

    public function test_un_cuestionario_se_exporta_a_csv_y_se_vuelve_a_importar_igual(): void
    {
        $this->actingAs($this->admin());
        foreach (InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail()->only('cuestionario_cognitivo_id', 'cuestionario_disc_id', 'cuestionario_situacional_id') as $id) {
            $original = \App\Models\Cuestionario::findOrFail($id);
            $csv = $this->get(route('admin.cuestionarios.exportar', $original))
                ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->getContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'con BOM, para que Excel lea las tildes');

            $archivo = \Illuminate\Http\UploadedFile::fake()->createWithContent('cuestionario.csv', $csv);
            $this->post(route('admin.cuestionarios.importar.store'), ['nombre' => 'Copia ' . $original->tipo, 'tipo' => $original->tipo, 'archivo' => $archivo])
                ->assertSessionHasNoErrors()->assertSessionMissing('errores_archivo');
            $copia = \App\Models\Cuestionario::where('nombre', 'Copia ' . $original->tipo)->firstOrFail();

            $servicio = app(\App\Services\CuestionarioArchivo::class);
            $this->assertSame($servicio->filas($original), $servicio->filas($copia), "el {$original->tipo} vuelve idéntico");
        }
    }

    public function test_un_archivo_con_errores_dice_en_que_linea_y_no_crea_nada(): void
    {
        $this->actingAs($this->admin());
        $antes = \App\Models\Cuestionario::count();
        $csv = "orden;enunciado;opcion_a;opcion_b;opcion_c;opcion_d;correcta;categoria\n"
             . "1;¿Cuántos jugadores hay en cancha?;3;4;5;6;C;Reglas\n"
             . "2;;a;b;c;d;E;Reglas\n";
        $archivo = \Illuminate\Http\UploadedFile::fake()->createWithContent('malo.csv', $csv);

        $this->post(route('admin.cuestionarios.importar.store'), ['nombre' => 'Malo', 'tipo' => 'cognitivo', 'archivo' => $archivo])
            ->assertSessionHas('errores_archivo', fn ($e) => collect($e)->contains(fn ($x) => str_contains($x, 'Línea 3')));
        $this->assertSame($antes, \App\Models\Cuestionario::count());
    }

    public function test_con_respuestas_no_se_edita_y_la_version_nueva_no_cambia_los_informes_viejos(): void
    {
        [$persona, $preguntas] = $this->candidatoEnFase1();
        $this->actingAs($persona)->get(route('evaluacion.fase1'))->assertOk();
        $this->postJson(route('evaluacion.fase1.respuesta'), ['pregunta_id' => $preguntas[0]->id, 'respuesta' => 'A'])->assertOk();

        $link = InviteLink::where('cargo', 'like', '%Minibaloncesto%')->firstOrFail();
        $v1 = \App\Models\Cuestionario::findOrFail($link->cuestionario_cognitivo_id);
        $sesion = SesionEvaluacion::latest('id')->firstOrFail();
        $this->assertSame($v1->id, (int) $sesion->cuestionario_cognitivo_id, 'la sesión guarda con qué se evaluó');

        // Bloqueado: ni se edita una pregunta ni se borra el cuestionario.
        $this->actingAs($this->admin());
        $this->put(route('admin.cuestionarios.preguntas.update', [$v1, $preguntas[0]]), ['enunciado' => 'Cambiada'])
            ->assertSessionHas('error');
        $this->assertNotSame('Cambiada', $preguntas[0]->fresh()->enunciado);
        $this->get(route('admin.cuestionarios.show', $v1))->assertOk()->assertSee('Crear versión nueva')->assertDontSee('+ Agregar pregunta');

        // Versión nueva, usada en los procesos.
        $this->post(route('admin.cuestionarios.version', $v1), ['usar_en_procesos' => 1])->assertRedirect();
        $v2 = \App\Models\Cuestionario::where('version_de_id', $v1->id)->firstOrFail();
        $this->assertSame(2, $v2->version);
        $this->assertStringEndsWith('· v2', $v2->nombre);
        $this->assertSame($v1->preguntasCognitivo()->count(), $v2->preguntasCognitivo()->count());
        $this->assertSame($v2->id, (int) $link->fresh()->cuestionario_cognitivo_id, 'los procesos pasan a la v2');

        // La v2 sí se edita; la sesión vieja sigue en la v1.
        $p2 = $v2->preguntasCognitivo()->orderBy('orden')->first();
        $this->get(route('admin.cuestionarios.preguntas.edit', [$v2, $p2]))->assertOk();
        $this->assertSame($v1->id, $sesion->fresh()->cuestionarioId('cognitivo'));
    }
}
