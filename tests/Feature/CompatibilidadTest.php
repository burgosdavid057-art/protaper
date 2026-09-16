<?php

namespace Tests\Feature;

use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompatibilidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_ranking_ordena_candidatos_por_compatibilidad(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $link = InviteLink::create([
            'created_by' => $admin->id, 'token' => Str::random(48),
            'cargo' => 'Auxiliar de logística', 'area' => 'Logística', 'ruta' => 'A',
            'max_uses' => 10, 'activo' => true,
        ]);

        // Dos candidatos con distinta compatibilidad
        foreach ([['Ana', 88], ['Beto', 40]] as [$nombre, $compat]) {
            $u = User::factory()->create(['name' => $nombre, 'role' => 'evaluado']);
            $e = Evaluado::create(['user_id' => $u->id, 'invite_link_id' => $link->id, 'cargo' => 'Auxiliar de logística', 'area' => 'Logística', 'ruta' => 'A']);
            $s = SesionEvaluacion::create(['evaluado_id' => $e->id, 'estado' => 'completada']);
            ReportePsicometrico::create([
                'sesion_evaluacion_id' => $s->id, 'estado' => 'completed',
                'score_cognitivo' => 70, 'compatibilidad' => $compat,
                'recomendacion_final' => "Recomendación de {$nombre}.",
            ]);
        }

        $res = $this->actingAs($admin)->get(route('admin.compatibilidad', ['invite' => $link->id]));

        $res->assertOk()->assertSee('Mejor candidato');
        // Ana (88) debe aparecer antes que Beto (40)
        $contenido = $res->getContent();
        $this->assertLessThan(strpos($contenido, 'Beto'), strpos($contenido, 'Ana'));
    }

    public function test_compatibilidad_requiere_admin(): void
    {
        $evaluado = User::factory()->create(['role' => 'evaluado']);
        $this->actingAs($evaluado)->get(route('admin.compatibilidad'))->assertForbidden();
    }
}
