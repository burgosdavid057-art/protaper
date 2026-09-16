<?php

namespace Tests\Feature;

use App\Models\Cuestionario;
use App\Models\SituacionalOpcion;
use Database\Seeders\PruebaGeneralSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruebaGeneralSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_la_prueba_general_con_colores_y_roles(): void
    {
        $this->seed(PruebaGeneralSeeder::class);

        $c = Cuestionario::where('nombre', PruebaGeneralSeeder::NOMBRE)->firstOrFail();
        $this->assertSame('situacional', $c->tipo);
        $this->assertSame(7, $c->situaciones()->count());

        // Cada opción tiene color y rol sugerido
        $sinColor = SituacionalOpcion::whereIn('situacional_situacion_id', $c->situaciones()->pluck('id'))
            ->whereNull('color')->count();
        $this->assertSame(0, $sinColor);

        // Idempotente
        $this->seed(PruebaGeneralSeeder::class);
        $this->assertSame(1, Cuestionario::where('nombre', PruebaGeneralSeeder::NOMBRE)->count());
    }
}
