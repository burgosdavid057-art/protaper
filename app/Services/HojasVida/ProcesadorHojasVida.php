<?php

namespace App\Services\HojasVida;

use App\Models\Convocatoria;
use App\Models\HojaVida;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Cola de análisis sin worker: el servidor (Plesk, PHP-FPM) no corre
 * `queue:work`, así que la cola es la propia tabla. Cada llamada toma UNA hoja
 * de vida pendiente y la analiza. La llaman:
 *  - el navegador de la coordinación, en bucle mientras mira la convocatoria
 *    (muestra el progreso y respeta las esperas que pida Groq);
 *  - el link público, después de responder a la estudiante (afterResponse);
 *  - el comando `hv:procesar`, por consola o tarea programada.
 *
 * Tomar una hoja de vida es atómico (UPDATE … WHERE estado = 'pendiente'): dos
 * pestañas abiertas no analizan la misma.
 */
class ProcesadorHojasVida
{
    public function __construct(private AnalizadorHojaVida $analizador) {}

    /**
     * Analiza la siguiente pendiente de la convocatoria.
     *
     * @return array{hoja: ?HojaVida, esperar: ?float, pendientes: int}
     *         `esperar`: segundos que pidió Groq (la hoja volvió a la cola).
     */
    public function siguiente(Convocatoria $convocatoria, float $esperaMaxima = 0): array
    {
        $this->rescatarColgadas($convocatoria);

        $hoja = $this->tomar($convocatoria);
        $esperar = null;
        if ($hoja) {
            $esperar = $this->procesar($hoja, $esperaMaxima);
        }

        return [
            'hoja'       => $hoja?->fresh(),
            'esperar'    => $esperar,
            'pendientes' => $convocatoria->hojasVida()->whereIn('estado', ['pendiente', 'procesando'])->count(),
        ];
    }

    /**
     * Analiza una hoja de vida concreta si nadie más la tiene tomada.
     * Devuelve los segundos de espera que pidió Groq, si los pidió.
     */
    public function procesarSiEstaLibre(HojaVida $hoja, float $esperaMaxima = 150): ?float
    {
        $tomada = HojaVida::whereKey($hoja->id)->where('estado', 'pendiente')
            ->update(['estado' => 'procesando', 'procesando_desde' => now()]);

        return $tomada ? $this->procesar($hoja->fresh(), $esperaMaxima) : null;
    }

    /** @return ?float segundos de espera pedidos por Groq */
    private function procesar(HojaVida $hoja, float $esperaMaxima): ?float
    {
        try {
            $this->analizador->analizar($hoja, $esperaMaxima);
            return null;
        } catch (LimiteGroqException $e) {
            // No es culpa de la hoja de vida: vuelve a la cola sin gastar intento.
            $hoja->update(['estado' => 'pendiente', 'procesando_desde' => null]);
            return $e->segundos;
        } catch (HojaVidaIlegibleException $e) {
            $hoja->update(['estado' => 'fallida', 'procesando_desde' => null, 'error' => Str::limit($e->getMessage(), 250)]);
        } catch (\Throwable $e) {
            Log::warning("HojaVida {$hoja->id}: " . $e->getMessage());
            $intentos = $hoja->intentos + 1;
            $hoja->update([
                'estado'           => $intentos >= (int) config('hojas_vida.max_intentos', 3) ? 'fallida' : 'pendiente',
                'intentos'         => $intentos,
                'procesando_desde' => null,
                'error'            => Str::limit($e->getMessage(), 250),
            ]);
        }

        return null;
    }

    private function tomar(Convocatoria $convocatoria): ?HojaVida
    {
        // Pocos reintentos: si otra pestaña ganó la carrera, se prueba la siguiente.
        for ($i = 0; $i < 5; $i++) {
            $id = $convocatoria->hojasVida()->where('estado', 'pendiente')->orderBy('id')->value('id');
            if (! $id) {
                return null;
            }
            $tomada = HojaVida::whereKey($id)->where('estado', 'pendiente')
                ->update(['estado' => 'procesando', 'procesando_desde' => now()]);
            if ($tomada) {
                return HojaVida::find($id);
            }
        }

        return null;
    }

    /**
     * Un análisis que murió a medias vuelve a la cola, y la caída CUENTA como
     * intento. Una caída de PHP por memoria o tiempo no es una excepción que
     * `procesar()` alcance a atrapar: sin esto, un archivo que tumba a PHP
     * volvería a la cola para siempre y trabaría la convocatoria.
     */
    private function rescatarColgadas(Convocatoria $convocatoria): void
    {
        $colgadas = fn () => $convocatoria->hojasVida()
            ->where('estado', 'procesando')
            ->where('procesando_desde', '<', now()->subMinutes((int) config('hojas_vida.minutos_procesando', 10)));
        $max = (int) config('hojas_vida.max_intentos', 3);

        // Primero las que ya agotaron sus intentos…
        $colgadas()->where('intentos', '>=', $max - 1)->update([
            'estado'           => 'fallida',
            'intentos'         => $max,
            'procesando_desde' => null,
            'error'            => 'El análisis se interrumpió varias veces (el archivo puede estar dañado o ser demasiado pesado).',
        ]);
        // …y las demás vuelven a la cola con un intento más.
        $colgadas()->update([
            'estado'           => 'pendiente',
            'procesando_desde' => null,
            'intentos'         => DB::raw('intentos + 1'),
        ]);
    }
}
