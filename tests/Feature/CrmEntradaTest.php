<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PeticionHttp;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * El equipo del Club entra a Talento con su sesión del CRM, sin segundo login.
 * El club-api (cp-quien-soy) es quien dice de quién es el token y qué módulos tiene.
 */
class CrmEntradaTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['portal.crm_api' => 'https://clubapi.test', 'portal.crm_modulo' => 'talento']);
    }

    /** Lo que responde el club-api ahora mismo (se puede cambiar a mitad de la prueba). */
    private array $respuestaCrm = [];

    private function crmDice(array $usuario, int $estado = 200): void
    {
        $primera = $this->respuestaCrm === [];
        $this->respuestaCrm = [$usuario, $estado];
        if ($primera) {
            Http::fake(['clubapi.test/cp-quien-soy' => function () {
                [$usuario, $estado] = $this->respuestaCrm;

                return $estado === 200
                    ? Http::response(['success' => true, 'ok' => true, 'user' => $usuario])
                    : Http::response(['success' => false, 'error' => 'Sesión no válida'], $estado);
            }]);
        }
    }

    private function entrar(string $destino = '/admin/procesos')
    {
        return $this->postJson('/crm/entrar', ['token' => self::TOKEN, 'destino' => $destino]);
    }

    public function test_siteadmin_entra_directo_y_queda_con_cuenta_enlazada(): void
    {
        $this->crmDice(['id' => 7, 'usuario' => 'juliana', 'nombre' => 'Juliana', 'rol' => 'siteadmin', 'modulos' => null, 'coach_id' => null]);

        $this->entrar()->assertOk()->assertJson(['ir' => url('/admin/procesos')]);

        $user = User::where('crm_usuario_id', 7)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isAdmin());
        $this->assertSame('Juliana', $user->name);
        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn (PeticionHttp $p) => $p->hasHeader('Authorization', 'Bearer ' . self::TOKEN));
    }

    public function test_entra_quien_tiene_la_casilla_del_modulo(): void
    {
        $this->crmDice(['id' => 9, 'usuario' => 'laura', 'nombre' => 'Laura', 'rol' => 'personal', 'modulos' => ['rrhh', 'talento'], 'coach_id' => null]);

        $this->entrar()->assertOk();
        $this->assertAuthenticated();
    }

    public function test_sin_la_casilla_no_entra_aunque_modulos_venga_vacio(): void
    {
        $this->crmDice(['id' => 3, 'usuario' => 'pedro', 'nombre' => 'Pedro', 'rol' => 'admin', 'modulos' => null, 'coach_id' => null]);

        $this->entrar()->assertForbidden();
        $this->assertGuest();
    }

    public function test_un_coach_no_entra_aunque_tenga_la_casilla(): void
    {
        $this->crmDice(['id' => 4, 'usuario' => 'coach1', 'nombre' => 'Coach', 'rol' => 'personal', 'modulos' => ['talento'], 'coach_id' => 12]);

        $this->entrar()->assertForbidden();
        $this->assertGuest();
    }

    public function test_sesion_del_crm_vencida(): void
    {
        $this->crmDice([], 401);

        $this->entrar()->assertStatus(401)->assertJson(['portal' => true]);
        $this->assertGuest();
    }

    public function test_si_el_crm_no_responde_lo_dice_sin_abrir_sesion(): void
    {
        Http::fake(['clubapi.test/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('caído')]);

        $this->entrar()->assertStatus(503);
        $this->assertGuest();
    }

    public function test_solo_redirige_dentro_del_panel(): void
    {
        $this->crmDice(['id' => 7, 'usuario' => 'juliana', 'nombre' => 'Juliana', 'rol' => 'siteadmin', 'modulos' => null, 'coach_id' => null]);

        $this->entrar('https://otro-sitio.com/robar')->assertJson(['ir' => url('/admin')]);
    }

    public function test_sin_sesion_el_panel_manda_a_entrar_por_el_crm(): void
    {
        config(['portal.solo_crm' => true]);

        $this->get('/admin/evaluados')->assertRedirect(route('crm.entrar', ['destino' => '/admin/evaluados']));
    }

    public function test_dentro_del_iframe_tambien_aunque_no_sea_solo_crm(): void
    {
        $this->get('/admin', ['Sec-Fetch-Dest' => 'iframe'])->assertRedirect(route('crm.entrar', ['destino' => '/admin']));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_con_solo_crm_el_equipo_no_entra_con_contrasena_pero_el_candidato_si(): void
    {
        config(['portal.solo_crm' => true]);
        User::factory()->create(['email' => 'talento@clubpromesas.com', 'password' => 'clave-de-prueba', 'role' => 'admin']);
        User::factory()->create(['email' => 'candidato@correo.com', 'password' => 'clave-de-prueba', 'role' => 'evaluado']);

        $this->post('/login', ['email' => 'talento@clubpromesas.com', 'password' => 'clave-de-prueba'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'candidato@correo.com', 'password' => 'clave-de-prueba']);
        $this->assertAuthenticated();
    }

    public function test_si_le_quitan_el_modulo_en_el_crm_sale_en_la_siguiente_revision(): void
    {
        $this->crmDice(['id' => 9, 'usuario' => 'laura', 'nombre' => 'Laura', 'rol' => 'personal', 'modulos' => ['talento'], 'coach_id' => null]);
        $this->entrar()->assertOk();
        $this->get('/admin/evaluados')->assertOk();

        $this->crmDice(['id' => 9, 'usuario' => 'laura', 'nombre' => 'Laura', 'rol' => 'personal', 'modulos' => ['rrhh'], 'coach_id' => null]);
        $this->travel(11)->minutes();

        $this->get('/admin/evaluados')->assertRedirect(route('crm.entrar', ['destino' => '/admin/evaluados']));
        $this->assertGuest();
    }

    public function test_sin_crm_configurado_la_entrada_no_existe(): void
    {
        config(['portal.crm_api' => '']);

        $this->get('/crm/entrar')->assertNotFound();
        $this->entrar()->assertNotFound();
    }
}
