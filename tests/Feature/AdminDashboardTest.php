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

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_carga_para_admin_sin_datos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Panel general')
            ->assertSee('Análisis con inteligencia artificial');
    }

    public function test_dashboard_rechaza_a_usuario_no_admin(): void
    {
        $evaluado = User::factory()->create(['role' => 'evaluado']);

        $this->actingAs($evaluado)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    /**
     * Caso con datos reales: informes completados (incluyendo un perfil DISC con
     * empate "DI"). Reproduce el escenario que provocó el 500 en producción
     * cuando el cálculo de distribución DISC se hacía sobre una Collection.
     */
    public function test_dashboard_carga_con_informes_completados(): void
    {
        $admin   = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create(['role' => 'admin']);

        $link = InviteLink::create([
            'created_by' => $creator->id,
            'token'      => Str::random(48),
            'cargo'      => 'Analista',
            'area'       => 'Financiera',
            'ruta'       => 'A',
            'max_uses'   => 50,
            'activo'     => true,
        ]);

        // Dos informes completados: uno con perfil simple "D", otro con empate "DI".
        foreach ([['D', 80], ['DI', 60]] as [$perfil, $score]) {
            $u  = User::factory()->create(['role' => 'evaluado']);
            $ev = Evaluado::create([
                'user_id'        => $u->id,
                'invite_link_id' => $link->id,
                'cargo'          => 'Analista',
                'area'           => 'Financiera',
                'ruta'           => 'A',
            ]);
            $sesion = SesionEvaluacion::create(['evaluado_id' => $ev->id, 'estado' => 'completada']);
            ReportePsicometrico::create([
                'sesion_evaluacion_id'  => $sesion->id,
                'score_cognitivo'       => $score,
                'disc_perfil_dominante' => $perfil,
                'estado'                => 'completed',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Promedio cognitivo')
            ->assertSee('Perfiles DISC dominantes')
            ->assertSee('Últimos informes');
    }
}
