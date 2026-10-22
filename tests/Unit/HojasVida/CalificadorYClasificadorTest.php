<?php

namespace Tests\Unit\HojasVida;

use App\Models\HojaVida;
use App\Services\HojasVida\CalificadorHojaVida as C;
use App\Services\HojasVida\ClasificadorHojasVida;
use Tests\TestCase;

class CalificadorYClasificadorTest extends TestCase
{
    private const CRITERIOS = [
        'a' => ['peso' => 10],
        'b' => ['peso' => 30],
        'c' => ['peso' => 60],
    ];

    public function test_puntaje_guia_pondera_por_peso(): void
    {
        // a cumple (10), b parcial (15 de 30), c no cumple (0 de 60) → 25/100.
        $guia = ['a' => ['estado' => 'cumple'], 'b' => ['estado' => 'parcial'], 'c' => ['estado' => 'no_cumple']];
        $this->assertSame(25, C::puntajeGuia($guia, self::CRITERIOS));
    }

    public function test_lo_no_verificable_no_resta(): void
    {
        // c no se pudo verificar: sale del cálculo → (10 + 30) / 40 = 100.
        $guia = ['a' => ['estado' => 'cumple'], 'b' => ['estado' => 'cumple'], 'c' => ['estado' => 'no_verificable']];
        $this->assertSame(100, C::puntajeGuia($guia, self::CRITERIOS));

        // Sin nada verificable no hay puntaje.
        $this->assertNull(C::puntajeGuia([], self::CRITERIOS));
    }

    public function test_puntaje_perfil_y_total(): void
    {
        $perfil = [['estado' => 'cumple'], ['estado' => 'parcial'], ['estado' => 'no_cumple'], ['estado' => 'cumple']];
        $this->assertSame(63, C::puntajePerfil($perfil)); // 2.5 / 4 = 62.5 → 63
        $this->assertNull(C::puntajePerfil([]));

        // Guía 40 %, perfil 60 %: 80×0,4 + 50×0,6 = 62.
        $this->assertSame(62, C::puntajeTotal(80, 50, 40));
        // Si falta un frente, cuenta solo el otro.
        $this->assertSame(80, C::puntajeTotal(80, null, 40));
        $this->assertSame(50, C::puntajeTotal(null, 50, 40));
    }

    public function test_los_deseables_pesan_la_mitad(): void
    {
        // Cumple los 2 principales y ninguno de los 2 deseables: 2 / (2 + 0,5 + 0,5) = 67.
        $perfil = [
            ['estado' => 'cumple', 'peso' => 1.0], ['estado' => 'cumple', 'peso' => 1.0],
            ['estado' => 'no_cumple', 'peso' => 0.5], ['estado' => 'no_cumple', 'peso' => 0.5],
        ];
        $this->assertSame(67, C::puntajePerfil($perfil));
    }

    /** Regresión de la corrida real: "Excel: cumple — se asume por ser estudiante… no hay evidencia". */
    public function test_un_cumple_sin_evidencia_no_es_un_cumple(): void
    {
        $this->assertSame('no_cumple', C::coherente('cumple', 'Se asume manejo de Excel por ser estudiante universitario, pero no hay evidencia explícita'));
        $this->assertSame('no_cumple', C::coherente('cumple', 'No se menciona clima laboral'));
        // Con una cita concreta hay algo relacionado: parcial.
        $this->assertSame('parcial', C::coherente('cumple', '"apoyo en bienestar laboral"; no se menciona clima'));
        // Lo coherente no se toca.
        $this->assertSame('cumple', C::coherente('cumple', '"aplicación y calificación de pruebas psicotécnicas"'));
        $this->assertSame('no_cumple', C::coherente('no_cumple', 'No se menciona'));
    }

    public function test_una_cita_que_no_esta_en_la_hoja_de_vida_no_sostiene_un_cumple(): void
    {
        $texto = "Experiencia: auxiliar de selección en Temporales Antioquia.\nAplicación y calificación de pruebas psicotécnicas.";

        $this->assertTrue(C::citasVerificadas('"aplicación y calificación de pruebas"', $texto));
        // Recortes con ".." y cambios de mayúsculas o espacios también cuentan.
        $this->assertTrue(C::citasVerificadas('"Auxiliar de   selección en Temporales.."', $texto));
        // Regresión de la corrida real: pedazos reales unidos con "—" y comas.
        $this->assertTrue(C::citasVerificadas('"Auxiliar de selección — aplicación y calificación de pruebas psicotécnicas, entrevistas"', $texto));
        $this->assertFalse(C::citasVerificadas('"diplomado en assessment center de 120 horas"', $texto));
        $this->assertNull(C::citasVerificadas('Sin citas textuales', $texto));

        $this->assertSame('parcial', C::conCitaReal('cumple', '"diplomado en assessment center"', $texto));
        $this->assertSame('cumple', C::conCitaReal('cumple', '"calificación de pruebas psicotécnicas"', $texto));
        $this->assertSame('no_cumple', C::conCitaReal('no_cumple', '"lo que sea inventado aquí"', $texto));
    }

    public function test_banda_y_veredicto(): void
    {
        $umbrales = ['alta' => 70, 'media' => 45];
        $this->assertSame('alta', C::banda(70, $umbrales));
        $this->assertSame('media', C::banda(45, $umbrales));
        $this->assertSame('baja', C::banda(44, $umbrales));

        $this->assertSame('adecuado', C::veredicto('alta', false));
        $this->assertSame('parcial', C::veredicto('media', false));
        $this->assertSame('no_adecuado', C::veredicto('baja', false));
        // Un excluyente sin cumplir manda sobre el puntaje.
        $this->assertSame('no_adecuado', C::veredicto('alta', true));
    }

    private function hojas(array $puntajes, array $excluidas = []): \Illuminate\Support\Collection
    {
        return collect($puntajes)->map(function ($p, $i) use ($excluidas) {
            $h = new HojaVida();
            $h->forceFill([
                'id' => $i + 1, 'puntaje_total' => $p, 'puntaje_perfil' => $p, 'puntaje_guia' => $p,
                'falla_excluyente' => in_array($i + 1, $excluidas, true),
            ]);
            return $h;
        });
    }

    private static function ids(array $hojas): array
    {
        return array_map(fn ($h) => $h->id, $hojas);
    }

    public function test_terna_con_doce_hojas_toma_tres_arriba_tres_al_centro_y_tres_abajo(): void
    {
        // Puntajes 100, 95, … 45: el id 1 es el mejor y el 12 el peor.
        $terna = ClasificadorHojasVida::clasificar($this->hojas(range(100, 45, 5)), 3);

        $this->assertSame([1, 2, 3], self::ids($terna['mejores']));
        $this->assertSame([10, 11, 12], self::ids($terna['lejanas']));
        // Lo que queda va de la 4 a la 9; el centro es 5, 6, 7.
        $this->assertSame([5, 6, 7], self::ids($terna['intermedias']));
        $this->assertCount(12, $terna['ranking']);
    }

    public function test_terna_con_pocas_hojas_reparte_por_tercios_sin_repetir(): void
    {
        $terna = ClasificadorHojasVida::clasificar($this->hojas([90, 80, 70, 60, 50]), 3);
        $this->assertSame([1, 2], self::ids($terna['mejores']));
        $this->assertSame([3, 4], self::ids($terna['intermedias']));
        $this->assertSame([5], self::ids($terna['lejanas']));

        $una = ClasificadorHojasVida::clasificar($this->hojas([70]), 3);
        $this->assertSame([1], self::ids($una['mejores']));
        $this->assertSame([], $una['intermedias']);
        $this->assertSame([], $una['lejanas']);

        $this->assertSame([], ClasificadorHojasVida::clasificar(collect(), 3)['ranking']);
    }

    public function test_quien_falla_un_excluyente_nunca_queda_entre_las_mejores(): void
    {
        // La 1 tiene el mejor puntaje pero no cumple un excluyente.
        $terna = ClasificadorHojasVida::clasificar($this->hojas([99, 80, 70, 60, 50, 40, 30, 20, 10], [1]), 3);

        $this->assertNotContains(1, self::ids($terna['mejores']));
        $this->assertSame(1, end($terna['ranking'])->id, 'va al fondo del ranking');
    }
}
