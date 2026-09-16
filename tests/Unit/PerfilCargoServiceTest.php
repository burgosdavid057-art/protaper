<?php

namespace Tests\Unit;

use App\Services\PerfilCargoService;
use PHPUnit\Framework\TestCase;

class PerfilCargoServiceTest extends TestCase
{
    private PerfilCargoService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new PerfilCargoService();
    }

    public function test_resuelve_perfil_por_area_de_las_cuatro_familias(): void
    {
        $this->assertSame('Logística', $this->svc->resolver('Logística')['nombre']);
        $this->assertSame('Administrativo', $this->svc->resolver('Administrativo')['nombre']);
        $this->assertSame('Financiero', $this->svc->resolver('Financiero')['nombre']);
        $this->assertSame('Comercial', $this->svc->resolver('Comercial')['nombre']);
    }

    public function test_es_insensible_a_acentos_y_mayusculas(): void
    {
        $this->assertSame('Logística', $this->svc->resolver('LOGISTICA')['nombre']);
        $this->assertSame('Logística', $this->svc->resolver('logística')['nombre']);
    }

    public function test_area_desconocida_cae_al_perfil_generico(): void
    {
        $this->assertSame('General', $this->svc->resolver('Producción')['nombre']);
        $this->assertSame('General', $this->svc->resolver(null)['nombre']);
    }

    public function test_el_bloque_de_prompt_incluye_competencias_del_cargo(): void
    {
        $bloque = $this->svc->bloquePrompt('Financiero', 'Analista financiero');

        $this->assertStringContainsString('Razonamiento numérico', $bloque);
        $this->assertStringContainsString('Umbral cognitivo esperado: 65/100', $bloque);
        $this->assertStringContainsString('PERFIL REQUERIDO DEL CARGO', $bloque);
    }
}
