<?php

namespace Tests\Feature;

use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Cubre la lógica nueva de registro: una persona puede aplicar a varios procesos
 * (links) con el mismo correo reutilizando su cuenta; el bloqueo de duplicado es
 * siempre POR LINK, nunca global.
 */
class EvaluadoRegistroTest extends TestCase
{
    use RefreshDatabase;

    private function crearLink(array $overrides = []): InviteLink
    {
        $creator = User::factory()->create(['role' => 'admin']);

        return InviteLink::create(array_merge([
            'created_by'        => $creator->id,
            'token'             => Str::random(48),
            'cargo'             => 'Analista',
            'area'              => 'Financiera',
            'ruta'              => 'A',
            'nombre_evaluacion' => 'Proceso de prueba',
            'max_uses'          => 50,
            'uses'              => 0,
            'activo'            => true,
            'tiene_cognitivo'   => true,
            'tiene_disc'        => false,
            'tiene_situacional' => false,
        ], $overrides));
    }

    /** Datos válidos del formulario de registro, con archivos falsos frescos. */
    private function payload(string $email, string $password = 'secret123'): array
    {
        return [
            'name'                  => 'Juan Pérez',
            'email'                 => $email,
            'password'              => $password,
            'password_confirmation' => $password,
            'cedula'                => '1098765432',
            'fecha_nacimiento'      => '2000-01-01',
            'ciudad'                => 'Bucaramanga',
            'telefono'              => '3001234567',
            'direccion'             => 'Calle 1 # 2-3',
            'acepta_terminos'       => '1',
            'tipo_documento'        => 'CC',
            'fecha_expedicion'      => '2018-01-15',
            'autoriza_antecedentes' => '1',
            'cv'         => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            'cedula_doc' => UploadedFile::fake()->image('cedula.jpg', 400, 400),
            'foto'       => UploadedFile::fake()->image('foto.jpg', 600, 600),
        ];
    }

    private function registrar(InviteLink $link, array $payload)
    {
        return $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('evaluar.registro.store', $link->token), $payload);
    }

    public function test_correo_nuevo_se_registra_crea_cuenta_evaluado_y_sesion(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        $res = $this->registrar($link, $this->payload('nuevo@ejemplo.com'));

        $res->assertOk()->assertJsonPath('redirect', route('evaluacion.inicio'));

        $this->assertDatabaseHas('users', ['email' => 'nuevo@ejemplo.com', 'role' => 'evaluado']);
        $this->assertSame(1, Evaluado::count());
        $this->assertSame(1, $link->fresh()->uses);
    }

    public function test_mismo_correo_puede_aplicar_a_otro_link_reusando_la_cuenta(): void
    {
        Storage::fake('local');
        $linkA = $this->crearLink(['nombre_evaluacion' => 'Proceso A']);
        $linkB = $this->crearLink(['nombre_evaluacion' => 'Proceso B']);

        $this->registrar($linkA, $this->payload('persona@ejemplo.com'))->assertOk();
        $this->registrar($linkB, $this->payload('persona@ejemplo.com'))->assertOk();

        // Una sola cuenta, dos registros (uno por link)
        $this->assertSame(1, User::where('email', 'persona@ejemplo.com')->count());
        $user = User::where('email', 'persona@ejemplo.com')->first();
        $this->assertSame(2, Evaluado::where('user_id', $user->id)->count());
        $this->assertEquals(
            [$linkA->id, $linkB->id],
            Evaluado::where('user_id', $user->id)->orderBy('id')->pluck('invite_link_id')->all()
        );
    }

    public function test_no_permite_registrarse_dos_veces_en_el_mismo_link(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        $this->registrar($link, $this->payload('repetido@ejemplo.com'))->assertOk();
        $res = $this->registrar($link, $this->payload('repetido@ejemplo.com'));

        $res->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['email']]);
        $this->assertSame(1, Evaluado::count());
    }

    public function test_correo_existente_con_contrasena_incorrecta_se_bloquea(): void
    {
        Storage::fake('local');
        $linkA = $this->crearLink(['nombre_evaluacion' => 'Proceso A']);
        $linkB = $this->crearLink(['nombre_evaluacion' => 'Proceso B']);

        $this->registrar($linkA, $this->payload('dueno@ejemplo.com', 'claveBuena1'))->assertOk();
        $res = $this->registrar($linkB, $this->payload('dueno@ejemplo.com', 'claveMala999'));

        $res->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['password']]);
        // No se creó un segundo evaluado
        $this->assertSame(1, Evaluado::count());
    }

    public function test_misma_cedula_no_puede_registrarse_dos_veces_en_el_mismo_link(): void
    {
        Storage::fake('local');
        $linkA = $this->crearLink(['nombre_evaluacion' => 'Proceso A']);
        $linkB = $this->crearLink(['nombre_evaluacion' => 'Proceso B']);

        $base = fn (string $email, string $cedula) => array_merge($this->payload($email), ['cedula' => $cedula]);

        // Candidato 1 en link A con cédula 1110001.
        $this->registrar($linkA, $base('candidato1@ejemplo.com', '1110001'))->assertOk();

        // Otra persona, MISMA cédula, MISMO link A -> bloqueado.
        $this->registrar($linkA, $base('candidato2@ejemplo.com', '1110001'))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['cedula']]);

        // La misma cédula en OTRO link (distinto proceso) -> permitido.
        $this->registrar($linkB, $base('candidato3@ejemplo.com', '1110001'))->assertOk();
    }

    public function test_varios_candidatos_desde_la_misma_ip_pueden_registrarse_en_el_mismo_link(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        // Dos personas distintas (cédulas distintas), misma IP por defecto, mismo link.
        $this->registrar($link, array_merge($this->payload('uno@ejemplo.com'), ['cedula' => '2010001']))->assertOk();
        $this->registrar($link, array_merge($this->payload('dos@ejemplo.com'), ['cedula' => '2020002']))->assertOk();

        $this->assertSame(2, Evaluado::count());
    }

    public function test_rechaza_campos_con_formato_invalido(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        $this->registrar($link, array_merge($this->payload('a@ejemplo.com'), ['cedula' => 'ABC123']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['cedula']]);

        $this->registrar($link, array_merge($this->payload('b@ejemplo.com'), ['ciudad' => 'Bogota123']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['ciudad']]);

        $this->registrar($link, array_merge($this->payload('c@ejemplo.com'), ['name' => 'Juan 123']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['name']]);

        $this->registrar($link, array_merge($this->payload('d@ejemplo.com'), ['telefono' => 'llamame']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['telefono']]);

        $this->assertSame(0, Evaluado::count());
    }

    public function test_rechaza_foto_que_no_es_imagen_real(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        $payload = $this->payload('foto@ejemplo.com');
        $payload['foto'] = UploadedFile::fake()->create('foto.jpg', 50, 'application/pdf'); // PDF disfrazado de .jpg

        $this->registrar($link, $payload)
            ->assertStatus(422)->assertJsonValidationErrors('foto');
        $this->assertSame(0, Evaluado::count());
    }

    public function test_rechaza_documento_adicional_de_formato_no_permitido(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();

        $payload = $this->payload('zip@ejemplo.com');
        $payload['otros'] = [UploadedFile::fake()->create('archivo.zip', 50, 'application/zip')];

        $this->registrar($link, $payload)
            ->assertStatus(422)->assertJsonValidationErrors('otros.0');
        $this->assertSame(0, Evaluado::count());
    }

    public function test_correo_de_administrador_no_puede_usarse_para_registro(): void
    {
        Storage::fake('local');
        $link = $this->crearLink();
        User::factory()->create(['email' => 'admin@empresa.com', 'role' => 'admin']);

        $res = $this->registrar($link, $this->payload('admin@empresa.com'));

        $res->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
        $this->assertSame(0, Evaluado::count());
    }
}
