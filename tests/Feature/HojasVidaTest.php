<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\HojaVida;
use App\Models\User;
use App\Services\CvTextoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PeticionHttp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\TestCase;

class HojasVidaTest extends TestCase
{
    use RefreshDatabase;

    private const TEXTO_HV = "HOJA DE VIDA\nLAURA MARCELA GÓMEZ RESTREPO\nPerfil profesional\nEstudiante de Psicología de noveno semestre de la Universidad Católica Luis Amigó.\n"
        . "Documento de identidad: 1036555444\nCelular: 3001234567\nE-Mail: laura.gomez@amigo.edu.co\nSemestre a cursar: 9\nNivel de Práctica: II\n"
        . "Experiencia: auxiliar de selección de personal en Comfama (2024). Aplicación de pruebas psicotécnicas.";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Sleep::fake();
        config(['portal.modulos' => ['hojas_vida']]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function convocatoria(array $extra = []): Convocatoria
    {
        return Convocatoria::create(array_merge([
            'token' => Str::random(48), 'agencia' => 'Fundación Las Golondrinas', 'ambito' => 'organizacional',
            'periodo' => '2026-2', 'requisitos' => ['Procesos de selección de personal', 'Manejo de pruebas psicológicas'],
            'excluyentes' => [], 'peso_guia' => 40, 'por_grupo' => 3, 'link_activo' => true, 'max_envios' => 50,
        ], $extra));
    }

    /** PNG de una "foto" con fondo blanco. */
    private static function fotoPng(int $w = 120, int $h = 150): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 250, 250, 250));
        imagefilledrectangle($im, (int) ($w * 0.3), (int) ($h * 0.2), (int) ($w * 0.7), $h, imagecolorallocate($im, 40, 40, 60));
        ob_start(); imagepng($im); imagedestroy($im);
        return (string) ob_get_clean();
    }

    /** Un .docx mínimo pero real (ZIP con word/document.xml), con foto opcional. */
    private static function docx(string $texto, string $nombre = 'HV. GOMEZ RESTREPO LAURA MARCELA (2026-2).docx', ?string $foto = null): UploadedFile
    {
        $parrafos = implode('', array_map(
            fn ($l) => '<w:p><w:r><w:t xml:space="preserve">' . htmlspecialchars($l, ENT_XML1) . '</w:t></w:r></w:p>',
            preg_split('/\R/', $texto)
        ));
        $imagen = $foto ? '<w:p><w:r><w:drawing><a:blip r:embed="rId9"/></w:drawing></w:r></w:p>' : '';
        $doc = '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<w:body>' . $imagen . $parrafos . '</w:body></w:document>';

        $ruta = tempnam(sys_get_temp_dir(), 'hv') . '.docx';
        $zip = new \ZipArchive();
        $zip->open($ruta, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', $doc);
        $rels = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . ($foto ? '<Relationship Id="rId9" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/>' : '')
            . '</Relationships>';
        $zip->addFromString('word/_rels/document.xml.rels', $rels);
        if ($foto) {
            $zip->addFromString('word/media/image1.png', $foto);
        }
        $zip->close();

        return new UploadedFile($ruta, $nombre, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    /** Respuestas simuladas de Groq: la foto (modelo de visión) y el análisis de texto. */
    private function fingirGroq(array $estadosRequisitos = ['cumple', 'parcial']): void
    {
        $guia = [];
        foreach (config('hojas_vida.criterios_guia') as $clave => $c) {
            if ($c['evalua'] === 'ia') {
                $guia[$clave] = ['estado' => 'cumple', 'evidencia' => "Evidencia de {$clave}"];
            }
        }
        $guia['ortografia'] = ['estado' => 'parcial', 'evidencia' => 'Faltan algunas tildes.'];

        Http::fake(['api.groq.com/*' => function (PeticionHttp $peticion) use ($guia, $estadosRequisitos) {
            if ($peticion['model'] === config('hojas_vida.modelo_vision')) {
                return Http::response(['choices' => [['message' => ['content' => json_encode(
                    ['estado' => 'cumple', 'evidencia' => 'Foto de frente con fondo blanco.']
                )]]]]);
            }

            return Http::response(['choices' => [['message' => ['content' => json_encode([
                'nombre'      => 'Laura Marcela Gómez Restrepo',
                'guia'        => $guia,
                'requisitos'  => array_map(fn ($e, $i) => ['n' => $i + 1, 'estado' => $e, 'evidencia' => "Requisito {$i}"], $estadosRequisitos, array_keys($estadosRequisitos)),
                'excluyentes' => [],
                'fortalezas'  => ['Experiencia en selección de personal'],
                'mejoras'     => ['Agregar la firma digital'],
                'alertas'     => [],
                'resumen'     => 'Se ajusta bien al perfil de selección de la agencia.',
            ])]]]]);
        }]);
    }

    // ───────────────────────────────────────────── módulos e instancia ──

    public function test_cada_instancia_solo_expone_sus_modulos(): void
    {
        $admin = $this->admin();
        $c = $this->convocatoria();

        // Instancia de la universidad: hojas de vida sí, psicométricos no.
        $this->actingAs($admin)->get(route('admin.convocatorias.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.invites'))->assertNotFound();
        $this->get(route('evaluar.bienvenida', ['token' => 'x']))->assertNotFound();
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('admin.convocatorias.index'));

        // Instancia del Club: al revés.
        config(['portal.modulos' => ['evaluacion', 'equipos']]);
        $this->actingAs($admin)->get(route('admin.convocatorias.index'))->assertNotFound();
        $this->get(route('postulacion.show', ['token' => $c->token]))->assertNotFound();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_la_marca_sale_de_la_configuracion(): void
    {
        config([
            'portal.marca' => 'Luis Amigó', 'portal.modulo' => 'Selección de Hojas de Vida',
            'portal.institucion' => 'Universidad Católica Luis Amigó', 'portal.logo_tipo' => 'horizontal',
            'portal.logo' => 'img/luisamigo/logo-48.png', 'portal.logo_grande' => 'img/luisamigo/logo-96.png',
            'portal.favicon' => 'img/luisamigo/escudo-64.png', 'portal.credito' => '',
            'portal.acento' => ['base' => '#007894', 'solido' => '#007894', 'texto' => '#007894', 'texto_oscuro' => '#2bb3c9'],
        ]);

        $this->get('/login')->assertOk()
            ->assertSee('img/luisamigo/logo-96.png')
            ->assertSee('Universidad Católica Luis Amigó')
            ->assertSee('--acento:#007894', false)
            ->assertDontSee('cape.png')
            ->assertDontSee('promesas');
    }

    public function test_un_color_invalido_en_el_env_no_rompe_la_hoja_de_estilos(): void
    {
        config(['portal.acento.base' => 'red;}</style><script>alert(1)</script>']);

        $this->get('/login')->assertOk()
            ->assertSee('--acento:#ef4444', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ───────────────────────────────────────────────── convocatorias ──

    public function test_admin_crea_una_convocatoria_con_requisitos_por_linea(): void
    {
        $this->actingAs($this->admin())->post(route('admin.convocatorias.store'), [
            'agencia' => 'Colegio San José', 'ambito' => 'educativo', 'periodo' => '2026-2',
            'requisitos' => "- Orientación vocacional\n2. Convivencia escolar\n\n3 meses de experiencia con niños",
            'deseables' => "Manejo de Excel",
            'excluyentes' => "Disponibilidad en la mañana",
            'peso_guia' => 30, 'por_grupo' => 3, 'max_envios' => 80, 'link_activo' => '1',
        ])->assertRedirect();

        $c = Convocatoria::firstOrFail();
        // Se quitan viñetas y numeración, pero no los números del texto.
        $this->assertSame(['Orientación vocacional', 'Convivencia escolar', '3 meses de experiencia con niños'], $c->requisitos);
        $this->assertSame(['Disponibilidad en la mañana'], $c->excluyentes);
        $this->assertSame(['Manejo de Excel'], $c->deseables);
        $this->assertSame(['principal', 'principal', 'principal', 'deseable'], array_column($c->criteriosPerfil(), 'tipo'));
        $this->assertSame(48, strlen($c->token));
        $this->assertTrue($c->link_activo);
    }

    public function test_sin_requisitos_usa_las_competencias_del_ambito_de_la_guia(): void
    {
        $c = $this->convocatoria(['requisitos' => [], 'ambito' => 'clinico', 'semestre_minimo' => 9, 'nivel_practica' => 'II']);

        $this->assertSame(config('hojas_vida.ambitos.clinico.competencias'), $c->requisitosEfectivos());
        $this->assertCount(2, $c->excluyentesEfectivos(), 'semestre mínimo y nivel son excluyentes');
    }

    // ──────────────────────────────────────────────── carga y análisis ──

    public function test_la_carga_rechaza_un_archivo_disfrazado_y_los_duplicados(): void
    {
        $admin = $this->admin();
        $c = $this->convocatoria();

        // Un ejecutable renombrado a .pdf.
        $falso = UploadedFile::fake()->createWithContent('HV. FALSA (2026-2).pdf', "MZ\x90\x00 esto no es un pdf");
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => $falso])
            ->assertStatus(422);

        $docx = self::docx(self::TEXTO_HV);
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => $docx])
            ->assertOk()->assertJson(['ok' => true]);

        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(self::TEXTO_HV)])
            ->assertStatus(422)->assertJsonFragment(['mensaje' => 'Ya estaba cargada (mismo archivo que «HV. GOMEZ RESTREPO LAURA MARCELA (2026-2).docx»).']);

        $this->assertSame(1, $c->hojasVida()->count());
        $hoja = $c->hojasVida()->first();
        $this->assertSame('pendiente', $hoja->estado);
        Storage::disk('local')->assertExists($hoja->archivo_path);
    }

    public function test_analiza_una_hoja_con_su_foto_y_calcula_los_puntajes(): void
    {
        $this->fingirGroq(['cumple', 'parcial']);
        $admin = $this->admin();
        $c = $this->convocatoria();
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(self::TEXTO_HV, foto: self::fotoPng())])->assertOk();

        $r = $this->actingAs($admin)->postJson(route('admin.convocatorias.procesar', $c))->assertOk();
        $r->assertJsonPath('pendientes', 0)->assertJsonPath('esperar', null)->assertJsonPath('hoja.estado', 'analizada');

        $hoja = HojaVida::firstOrFail();
        $this->assertSame('Laura Marcela Gómez Restrepo', $hoja->nombre);
        $this->assertSame('1036555444', $hoja->documento, 'detectado en el texto');
        Storage::disk('local')->assertExists($hoja->foto_path);

        // La foto la juzgó el modelo de visión; el nombre del archivo, la regla.
        $this->assertSame(['estado' => 'cumple', 'evidencia' => 'Foto de frente con fondo blanco.', 'fuente' => 'vision'], $hoja->guia['foto']);
        $this->assertSame('cumple', $hoja->guia['nombre_archivo']['estado']);

        // Lo que se MIDE lo decide la regla, no el modelo: el nombre está en
        // mayúsculas y el perfil del texto de prueba es de un solo renglón.
        $this->assertSame(['cumple', 'regla'], [$hoja->guia['nombre']['estado'], $hoja->guia['nombre']['fuente']]);
        $this->assertSame(['no_cumple', 'regla'], [$hoja->guia['perfil_extension']['estado'], $hoja->guia['perfil_extension']['fuente']]);

        // Perfil: cumple + parcial = 75. Guía: pierde la extensión del perfil (peso 7)
        // y media ortografía (3,5 de 7) → 89,5 → 90.
        $this->assertSame(75, $hoja->puntaje_perfil);
        $this->assertSame(90, $hoja->puntaje_guia);
        $this->assertSame(81, $hoja->puntaje_total);   // 90×0,4 + 75×0,6
        $this->assertSame('alta', $hoja->banda);
        $this->assertSame('adecuado', $hoja->veredicto);
        $this->assertSame('Procesos de selección de personal', $hoja->perfil[0]['requisito']);

        // A Groq no viajan el correo ni los números de contacto.
        Http::assertSent(function (PeticionHttp $p) {
            if ($p['model'] === config('hojas_vida.modelo_vision')) {
                return false;
            }
            $texto = json_encode($p['messages'], JSON_UNESCAPED_UNICODE);
            return str_contains($texto, '[correo @amigo.edu.co]')
                && ! str_contains($texto, 'laura.gomez@')
                && ! str_contains($texto, '3001234567')
                && ! str_contains($texto, '1036555444');
        });
    }

    public function test_si_groq_pide_esperar_la_hoja_vuelve_a_la_cola_sin_gastar_intento(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['error' => ['message' => 'Rate limit']], 429, ['retry-after' => '7'])]);
        $admin = $this->admin();
        $c = $this->convocatoria();
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(self::TEXTO_HV)])->assertOk();

        $this->actingAs($admin)->postJson(route('admin.convocatorias.procesar', $c))
            ->assertOk()->assertJsonPath('esperar', 7.5)->assertJsonPath('pendientes', 1);

        $hoja = HojaVida::firstOrFail();
        $this->assertSame('pendiente', $hoja->estado);
        $this->assertSame(0, $hoja->intentos);
    }

    public function test_un_archivo_sin_texto_falla_de_una_vez_con_un_mensaje_claro(): void
    {
        Http::fake();
        $admin = $this->admin();
        $c = $this->convocatoria();
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(' ')])->assertOk();

        $this->actingAs($admin)->postJson(route('admin.convocatorias.procesar', $c))
            ->assertOk()->assertJsonPath('hoja.estado', 'fallida');

        $this->assertStringContainsString('No se pudo leer el texto', HojaVida::firstOrFail()->error);
        Http::assertNothingSent();
    }

    public function test_un_docx_bomba_zip_no_se_descomprime(): void
    {
        Http::fake();
        $admin = $this->admin();
        $c = $this->convocatoria();
        // ~21 MB de XML que comprimidos pesan unos KB.
        $bomba = self::docx(str_repeat('A', CvTextoService::MAX_XML_BYTES + 1024 * 1024), 'HV. BOMBA (2026-2).docx');

        // Primera barrera: la carga lo rechaza.
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => $bomba])->assertStatus(422);

        // Segunda barrera: aunque llegara al disco, el extractor no lo descomprime.
        Storage::disk('local')->put('hv/bomba.docx', file_get_contents($bomba->getRealPath()));
        $c->hojasVida()->create([
            'origen' => 'lote', 'archivo_path' => 'hv/bomba.docx', 'archivo_nombre' => 'HV. BOMBA (2026-2).docx',
            'archivo_ext' => 'docx', 'archivo_bytes' => 1, 'archivo_hash' => str_repeat('b', 64),
        ]);
        $this->actingAs($admin)->postJson(route('admin.convocatorias.procesar', $c))
            ->assertOk()->assertJsonPath('hoja.estado', 'fallida');
        Http::assertNothingSent();
    }

    /**
     * Regresión (revisión de código): una caída de PHP por memoria o tiempo no
     * es una excepción; el análisis queda "procesando" y antes volvía a la cola
     * para siempre. Ahora cuenta como intento y, al agotarlos, falla.
     */
    public function test_un_analisis_que_se_cae_varias_veces_termina_como_fallido(): void
    {
        Http::fake();
        $admin = $this->admin();
        $c = $this->convocatoria();
        $colgada = fn (int $intentos, string $hash) => $c->hojasVida()->create([
            'origen' => 'lote', 'archivo_path' => 'hv/x.pdf', 'archivo_nombre' => 'x.pdf', 'archivo_ext' => 'pdf',
            'archivo_bytes' => 1, 'archivo_hash' => str_repeat($hash, 64), 'estado' => 'procesando',
            'procesando_desde' => now()->subMinutes(11), 'intentos' => $intentos,
        ]);
        $ultima = $colgada(2, 'a');      // ya se cayó 2 veces: con esta, agota los 3 intentos
        $primera = $colgada(0, 'b');     // primera caída: vuelve a la cola con 1 intento

        $this->actingAs($admin)->postJson(route('admin.convocatorias.procesar', $c))->assertOk();

        $this->assertSame('fallida', $ultima->fresh()->estado);
        $this->assertSame(1, $primera->fresh()->intentos);
    }

    public function test_la_carga_en_lote_exige_la_autorizacion_de_la_coordinacion(): void
    {
        $admin = $this->admin();
        $c = $this->convocatoria();

        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['archivo' => self::docx(self::TEXTO_HV)])
            ->assertStatus(422)->assertJsonValidationErrors('autorizado');

        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(self::TEXTO_HV)])
            ->assertOk();
        $this->assertNotNull(HojaVida::firstOrFail()->consentimiento_at);
    }

    // ───────────────────────────────────────────────── terna e informes ──

    public function test_la_convocatoria_muestra_la_terna_y_el_informe_para_la_agencia(): void
    {
        $admin = $this->admin();
        $c = $this->convocatoria();
        foreach ([['Ana Ruiz', 91], ['Beto Gil', 72], ['Caro Paz', 55], ['Dani Sol', 30]] as $i => [$nombre, $p]) {
            $c->hojasVida()->create([
                'origen' => 'lote', 'archivo_path' => "hv/x{$i}.pdf", 'archivo_nombre' => "x{$i}.pdf", 'archivo_ext' => 'pdf',
                'archivo_bytes' => 10, 'archivo_hash' => str_repeat((string) $i, 64), 'nombre' => $nombre,
                'estado' => 'analizada', 'puntaje_total' => $p, 'puntaje_perfil' => $p, 'puntaje_guia' => $p,
                'banda' => $p >= 70 ? 'alta' : ($p >= 45 ? 'media' : 'baja'), 'veredicto' => $p >= 70 ? 'adecuado' : 'no_adecuado',
                'resumen' => "Resumen de {$nombre}", 'guia' => [], 'perfil' => [['requisito' => 'R1', 'estado' => 'cumple', 'evidencia' => "Evidencia de {$nombre}"]],
                'analizada_at' => now(),
            ]);
        }

        $this->actingAs($admin)->get(route('admin.convocatorias.show', $c))->assertOk()
            ->assertSeeInOrder(['Más cercanas al perfil', 'Ana Ruiz', 'Beto Gil', 'Medianamente cercanas', 'Caro Paz', 'Lejanas al perfil', 'Dani Sol']);

        $this->actingAs($admin)->get(route('admin.convocatorias.informe', $c))->assertOk()
            ->assertSee('Informe de selección de hojas de vida')
            ->assertSee('Resumen de Ana Ruiz');

        $ana = HojaVida::where('nombre', 'Ana Ruiz')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.hojas.show', $ana))->assertOk()
            ->assertSee('Evidencia de Ana Ruiz')
            ->assertSee('1<small> de 4</small>', false);
    }

    public function test_eliminar_la_convocatoria_borra_los_archivos(): void
    {
        $admin = $this->admin();
        $c = $this->convocatoria();
        $this->actingAs($admin)->postJson(route('admin.convocatorias.subir', $c), ['autorizado' => '1', 'archivo' => self::docx(self::TEXTO_HV)])->assertOk();
        $ruta = HojaVida::firstOrFail()->archivo_path;

        $this->actingAs($admin)->delete(route('admin.convocatorias.destroy', $c))->assertRedirect();

        Storage::disk('local')->assertMissing($ruta);
        $this->assertSame(0, HojaVida::count());
    }

    // ──────────────────────────────────────────────── link de estudiantes ──

    private function postulacion(array $extra = []): array
    {
        return array_merge([
            'nombre' => 'Laura Marcela Gómez Restrepo', 'documento' => '1036555444', 'correo' => 'laura.gomez@amigo.edu.co',
            'celular' => '300 123 4567', 'semestre' => 9, 'nivel' => 'II', 'consentimiento' => '1',
            'archivo' => self::docx(self::TEXTO_HV),
        ], $extra);
    }

    public function test_una_estudiante_se_postula_por_el_link_y_su_hoja_se_analiza(): void
    {
        $this->fingirGroq();
        $c = $this->convocatoria();

        $this->get(route('postulacion.show', ['token' => $c->token]))->assertOk()->assertSee('Fundación Las Golondrinas');

        $this->postJson(route('postulacion.store', ['token' => $c->token]), $this->postulacion())
            ->assertOk()->assertJson(['redirect' => route('postulacion.enviada', ['token' => $c->token])]);

        $hoja = HojaVida::firstOrFail();
        $this->assertSame('link', $hoja->origen);
        $this->assertSame('3001234567', $hoja->celular);
        $this->assertSame('II', $hoja->nivel_practica);
        $this->assertNotNull($hoja->consentimiento_at);
        // Se analizó después de responder.
        $this->assertSame('analizada', $hoja->estado);
        // El nombre declarado por la estudiante manda sobre el que lea la IA.
        $this->assertSame('Laura Marcela Gómez Restrepo', $hoja->nombre);
    }

    public function test_el_link_rechaza_documento_repetido_y_falta_de_consentimiento(): void
    {
        $this->fingirGroq();
        $c = $this->convocatoria();
        $this->postJson(route('postulacion.store', ['token' => $c->token]), $this->postulacion())->assertOk();

        $this->postJson(route('postulacion.store', ['token' => $c->token]), $this->postulacion([
            'archivo' => self::docx(self::TEXTO_HV . "\nOtra versión"),
        ]))->assertStatus(422)->assertJsonValidationErrors('documento');

        $this->postJson(route('postulacion.store', ['token' => $c->token]), $this->postulacion([
            'documento' => '999888777', 'consentimiento' => null, 'archivo' => self::docx('otra'),
        ]))->assertStatus(422)->assertJsonValidationErrors('consentimiento');

        $this->assertSame(1, HojaVida::count());
    }

    public function test_un_link_cerrado_no_recibe_hojas_de_vida(): void
    {
        $c = $this->convocatoria(['link_activo' => false]);

        $this->get(route('postulacion.show', ['token' => $c->token]))->assertOk()->assertSee('ya no recibe hojas de vida');
        $this->postJson(route('postulacion.store', ['token' => $c->token]), $this->postulacion())
            ->assertStatus(422);
        $this->assertSame(0, HojaVida::count());

        $this->get(route('postulacion.show', ['token' => 'tokenquenoexiste1234567890']))->assertNotFound();
    }
}
