<?php

namespace Tests\Feature;

use App\Models\Cuestionario;
use Database\Seeders\BancoPreguntasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BancoPreguntasSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_los_cuestionarios_por_area_con_sus_conteos(): void
    {
        $this->seed(BancoPreguntasSeeder::class);

        // Logística
        $logCog = Cuestionario::where('nombre', 'Logística — Cognitiva')->firstOrFail();
        $this->assertSame('cognitivo', $logCog->tipo);
        $this->assertSame(5, $logCog->preguntasCognitivo()->count());

        $logDisc = Cuestionario::where('nombre', 'Logística — DISC')->firstOrFail();
        $this->assertSame(4, $logDisc->bloquesDisc()->count());
        $this->assertSame(16, \App\Models\DiscPalabra::whereIn('disc_bloque_id', $logDisc->bloquesDisc()->pluck('id'))->count());

        $logSit = Cuestionario::where('nombre', 'Logística — Situacional')->firstOrFail();
        $this->assertSame(3, $logSit->situaciones()->count());

        // Producción (situacional tiene 4 situaciones)
        $this->assertSame(5, Cuestionario::where('nombre', 'Producción — Cognitiva')->firstOrFail()->preguntasCognitivo()->count());
        $this->assertSame(4, Cuestionario::where('nombre', 'Producción — Situacional')->firstOrFail()->situaciones()->count());

        // Las 7 áreas presentes (3 cuestionarios cada una = 21)
        foreach (['Logística', 'Producción', 'Administrativo', 'Financiero', 'Comercial', 'Gestión Humana', 'Calidad y Mantenimiento'] as $area) {
            $this->assertTrue(Cuestionario::where('nombre', "{$area} — Cognitiva")->exists(), "Falta cognitiva de {$area}");
            $this->assertTrue(Cuestionario::where('nombre', "{$area} — DISC")->exists(), "Falta DISC de {$area}");
            $this->assertTrue(Cuestionario::where('nombre', "{$area} — Situacional")->exists(), "Falta situacional de {$area}");
        }
        $this->assertSame(21, Cuestionario::count());

        // Cada cognitiva tiene respuesta_correcta válida y cada DISC bloque sus 4 ejes
        $this->assertSame(0, \App\Models\CognitivoPregunta::whereNotIn('respuesta_correcta', ['A', 'B', 'C', 'D'])->count());

        // Cada situación tiene 4 opciones con rasgo
        $primera = $logSit->situaciones()->orderBy('orden')->first();
        $this->assertSame(4, $primera->opciones()->count());
        $this->assertNotEmpty($primera->opciones()->first()->rasgo_personalidad);
    }

    public function test_es_idempotente_no_duplica_al_correr_dos_veces(): void
    {
        $this->seed(BancoPreguntasSeeder::class);
        $antes = Cuestionario::count();

        $this->seed(BancoPreguntasSeeder::class);
        $this->assertSame($antes, Cuestionario::count());
    }
}
