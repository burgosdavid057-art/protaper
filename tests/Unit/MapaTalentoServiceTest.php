<?php

namespace Tests\Unit;

use App\Services\MapaTalentoService;
use PHPUnit\Framework\TestCase;

class MapaTalentoServiceTest extends TestCase
{
    private MapaTalentoService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new MapaTalentoService();
    }

    public function test_devuelve_los_ocho_colores_en_rango_0_100(): void
    {
        $mapa = $this->svc->calcular(70, ['D' => 1, 'I' => 2, 'S' => 1, 'C' => 0], 'Comercial', ['Carismático', 'Proactivo']);

        $this->assertCount(8, $mapa);
        foreach (MapaTalentoService::COLORES as $key => $_) {
            $this->assertArrayHasKey($key, $mapa);
            $this->assertGreaterThanOrEqual(0, $mapa[$key]);
            $this->assertLessThanOrEqual(100, $mapa[$key]);
        }
    }

    public function test_analisis_refleja_el_cognitivo(): void
    {
        $mapa = $this->svc->calcular(80, ['D' => 1, 'I' => 1, 'S' => 1, 'C' => 1], 'Producción', []);
        $this->assertSame(80, $mapa['Amarillo_Analisis']);
    }

    public function test_perfil_comercial_eleva_el_azul(): void
    {
        $comercial = $this->svc->calcular(50, ['D' => 0, 'I' => 4, 'S' => 0, 'C' => 0], 'Comercial', []);
        $tecnico   = $this->svc->calcular(50, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 4], 'Producción', []);
        $this->assertGreaterThan($tecnico['Azul_Comercial'], $comercial['Azul_Comercial']);
    }

    public function test_sin_datos_no_falla_y_da_ceros_razonables(): void
    {
        $mapa = $this->svc->calcular(null, ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0], null, []);
        $this->assertSame(0, $mapa['Amarillo_Analisis']);
        $this->assertSame(0, $mapa['Azul_Comercial']);
    }

    public function test_indice_por_area_promedia_los_colores_de_cada_area(): void
    {
        // Azul 90, Morado 60 → Innovación = promedio(90,60) = 75.
        $indice = MapaTalentoService::indicePorArea(['Azul' => 90, 'Morado' => 60]);

        $this->assertArrayHasKey('Innovación / Mejora Continua', $indice);
        $this->assertSame(75, $indice['Innovación / Mejora Continua']);
        // Todas las áreas presentes y en rango.
        $this->assertCount(8, $indice);
        foreach ($indice as $pct) {
            $this->assertGreaterThanOrEqual(0, $pct);
            $this->assertLessThanOrEqual(100, $pct);
        }
    }
}
