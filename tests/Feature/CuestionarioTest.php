<?php

namespace Tests\Feature;

use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalSituacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CuestionarioTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function cuestionarioCognitivo(string $nombre = 'Cognitiva A', int $preguntas = 1): Cuestionario
    {
        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'cognitivo', 'activo' => true]);
        for ($i = 1; $i <= $preguntas; $i++) {
            CognitivoPregunta::create([
                'cuestionario_id'    => $c->id,
                'orden'              => $i,
                'enunciado'          => "Enunciado {$nombre} {$i}",
                'opcion_a'           => 'A', 'opcion_b' => 'B', 'opcion_c' => 'C', 'opcion_d' => 'D',
                'respuesta_correcta' => 'A',
            ]);
        }
        return $c;
    }

    public function test_admin_crea_un_cuestionario(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.store'), ['nombre' => 'Cognitiva operativos', 'tipo' => 'cognitivo'])
            ->assertRedirect();

        $this->assertDatabaseHas('cuestionarios', ['nombre' => 'Cognitiva operativos', 'tipo' => 'cognitivo']);
    }

    public function test_admin_agrega_pregunta_cognitiva_con_orden_incremental(): void
    {
        $c = Cuestionario::create(['nombre' => 'Cog', 'tipo' => 'cognitivo', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.preguntas.store', $c), [
                'enunciado' => '¿2+2?', 'opcion_a' => '3', 'opcion_b' => '4', 'opcion_c' => '5', 'opcion_d' => '6',
                'respuesta_correcta' => 'B', 'categoria' => 'Numérico',
            ])->assertRedirect(route('admin.cuestionarios.show', $c));

        $this->assertDatabaseHas('cognitivo_preguntas', [
            'cuestionario_id' => $c->id, 'enunciado' => '¿2+2?', 'respuesta_correcta' => 'B', 'orden' => 1,
        ]);
    }

    public function test_no_se_pueden_agregar_preguntas_a_cuestionario_no_cognitivo(): void
    {
        $disc = Cuestionario::create(['nombre' => 'Disc', 'tipo' => 'disc', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.preguntas.store', $disc), [
                'enunciado' => 'x', 'opcion_a' => 'a', 'opcion_b' => 'b', 'opcion_c' => 'c', 'opcion_d' => 'd',
                'respuesta_correcta' => 'A',
            ])->assertNotFound();
    }

    public function test_no_se_puede_eliminar_cuestionario_en_uso_por_un_proceso(): void
    {
        $admin = $this->admin();
        $c = $this->cuestionarioCognitivo();
        InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48),
            'cargo' => 'X', 'area' => 'Y', 'ruta' => 'A', 'max_uses' => 5, 'activo' => true,
            'tiene_cognitivo' => true, 'cuestionario_cognitivo_id' => $c->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.cuestionarios.destroy', $c))
            ->assertRedirect();

        $this->assertDatabaseHas('cuestionarios', ['id' => $c->id]); // sigue existiendo
    }

    public function test_crear_proceso_exige_al_menos_un_cuestionario(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.invites.store'), [
                'cargo' => 'Analista', 'area' => 'Financiero', 'ruta' => 'A', 'max_uses' => 10,
            ])
            ->assertSessionHasErrors('fases');

        $this->assertSame(0, InviteLink::count());
    }

    public function test_crear_proceso_con_cuestionario_cognitivo_activa_solo_esa_fase(): void
    {
        $c = $this->cuestionarioCognitivo();

        $this->actingAs($this->admin())
            ->post(route('admin.invites.store'), [
                'cargo' => 'Analista', 'area' => 'Financiero', 'ruta' => 'A', 'max_uses' => 10,
                'cuestionario_cognitivo_id' => $c->id,
            ])->assertRedirect();

        $invite = InviteLink::firstOrFail();
        $this->assertTrue($invite->tiene_cognitivo);
        $this->assertFalse($invite->tiene_disc);
        $this->assertFalse($invite->tiene_situacional);
        $this->assertSame($c->id, $invite->cuestionario_cognitivo_id);
    }

    public function test_admin_agrega_un_bloque_disc_con_sus_cuatro_palabras(): void
    {
        $c = Cuestionario::create(['nombre' => 'Disc A', 'tipo' => 'disc', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.bloques.store', $c), [
                'palabras' => ['D' => 'Decidido', 'I' => 'Sociable', 'S' => 'Paciente', 'C' => 'Preciso'],
            ])->assertRedirect(route('admin.cuestionarios.show', $c));

        $bloque = \App\Models\DiscBloque::where('cuestionario_id', $c->id)->firstOrFail();
        $this->assertSame(4, $bloque->palabras()->count());
        $this->assertDatabaseHas('disc_palabras', ['disc_bloque_id' => $bloque->id, 'eje' => 'D', 'palabra' => 'Decidido']);
        $this->assertDatabaseHas('disc_palabras', ['disc_bloque_id' => $bloque->id, 'eje' => 'C', 'palabra' => 'Preciso']);
    }

    public function test_bloque_disc_exige_las_cuatro_palabras(): void
    {
        $c = Cuestionario::create(['nombre' => 'Disc B', 'tipo' => 'disc', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.bloques.store', $c), [
                'palabras' => ['D' => 'Decidido', 'I' => 'Sociable'],
            ])->assertSessionHasErrors(['palabras.S', 'palabras.C']);

        $this->assertSame(0, \App\Models\DiscBloque::count());
    }

    public function test_admin_agrega_una_situacion_con_sus_opciones_y_rasgos(): void
    {
        $c = Cuestionario::create(['nombre' => 'Sit A', 'tipo' => 'situacional', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.situaciones.store', $c), [
                'enunciado' => 'Un cliente molesto te reclama.',
                'opciones' => [
                    'A' => ['texto' => 'Escucho y resuelvo', 'rasgo' => 'proactivo'],
                    'B' => ['texto' => 'Lo paso a mi jefe', 'rasgo' => 'evasivo'],
                    'C' => ['texto' => 'Me molesto', 'rasgo' => 'reactivo'],
                    'D' => ['texto' => 'Lo ignoro', 'rasgo' => 'pasivo'],
                ],
            ])->assertRedirect(route('admin.cuestionarios.show', $c));

        $situacion = SituacionalSituacion::where('cuestionario_id', $c->id)->firstOrFail();
        $this->assertSame(4, $situacion->opciones()->count());
        $this->assertDatabaseHas('situacional_opciones', [
            'situacional_situacion_id' => $situacion->id, 'letra' => 'A',
            'texto' => 'Escucho y resuelvo', 'rasgo_personalidad' => 'proactivo',
        ]);
    }

    public function test_situacion_guarda_color_y_rol_sugerido(): void
    {
        $c = Cuestionario::create(['nombre' => 'Sit color', 'tipo' => 'situacional', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.situaciones.store', $c), [
                'enunciado' => 'Un caso general.',
                'opciones' => [
                    'A' => ['texto' => 'Analizo', 'rasgo' => 'analitico', 'color' => 'Azul', 'rol' => 'Analista'],
                    'B' => ['texto' => 'Innovo', 'rasgo' => 'creativo', 'color' => 'Morado', 'rol' => 'Diseñador'],
                    'C' => ['texto' => 'Controlo', 'rasgo' => 'riguroso', 'color' => 'Verde', 'rol' => 'Auditor'],
                    'D' => ['texto' => 'Improviso', 'rasgo' => 'riesgo', 'color' => 'Riesgo Crítico', 'rol' => 'Auxiliar'],
                ],
            ])->assertRedirect(route('admin.cuestionarios.show', $c));

        $this->assertDatabaseHas('situacional_opciones', ['letra' => 'A', 'color' => 'Azul', 'rol_sugerido' => 'Analista']);
        $this->assertDatabaseHas('situacional_opciones', ['letra' => 'D', 'color' => 'Riesgo Crítico']);
    }

    public function test_situacion_rechaza_color_invalido(): void
    {
        $c = Cuestionario::create(['nombre' => 'Sit color inv', 'tipo' => 'situacional', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.situaciones.store', $c), [
                'enunciado' => 'x',
                'opciones' => [
                    'A' => ['texto' => 'a', 'rasgo' => 'r', 'color' => 'Rosado'], // color no permitido
                    'B' => ['texto' => 'b', 'rasgo' => 'r'],
                    'C' => ['texto' => 'c', 'rasgo' => 'r'],
                    'D' => ['texto' => 'd', 'rasgo' => 'r'],
                ],
            ])->assertSessionHasErrors('opciones.A.color');
    }

    public function test_no_se_pueden_agregar_bloques_a_cuestionario_no_disc(): void
    {
        $cog = Cuestionario::create(['nombre' => 'Cog', 'tipo' => 'cognitivo', 'activo' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.cuestionarios.bloques.store', $cog), [
                'palabras' => ['D' => 'a', 'I' => 'b', 'S' => 'c', 'C' => 'd'],
            ])->assertNotFound();
    }

    public function test_fase1_carga_solo_las_preguntas_del_cuestionario_del_proceso(): void
    {
        $admin = $this->admin();
        $c1 = $this->cuestionarioCognitivo('Cuestionario UNO');
        $c2 = $this->cuestionarioCognitivo('Cuestionario DOS');

        $link = InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48),
            'cargo' => 'Op', 'area' => 'Logística', 'ruta' => 'A', 'max_uses' => 5, 'activo' => true,
            'tiene_cognitivo' => true, 'cuestionario_cognitivo_id' => $c1->id,
        ]);

        $persona = User::factory()->create(['role' => 'evaluado']);
        $evaluado = Evaluado::create([
            'user_id' => $persona->id, 'invite_link_id' => $link->id,
            'cargo' => 'Op', 'area' => 'Logística', 'ruta' => 'A',
        ]);
        SesionEvaluacion::create(['evaluado_id' => $evaluado->id, 'estado' => 'pendiente']);

        $this->actingAs($persona)
            ->get(route('evaluacion.fase1'))
            ->assertOk()
            ->assertSee('Enunciado Cuestionario UNO 1')
            ->assertDontSee('Enunciado Cuestionario DOS 1');
    }
}
