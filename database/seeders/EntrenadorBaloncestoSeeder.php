<?php

namespace Database\Seeders;

use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use App\Models\InviteLink;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalSituacion;
use App\Models\User;
use Database\Seeders\Entrenadores\Bancos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Convocatoria de ENTRENADORES del Club Promesas.
 *
 * Crea los cuestionarios de Entrenadores\Bancos (4 de conocimiento, 2 DISC y
 * 5 de situaciones) y un proceso por perfil. El contenido vive en Bancos; aquí
 * solo se decide el ORDEN de las opciones:
 *
 *  - Conocimiento: la letra correcta se reparte pareja entre A, B, C y D con
 *    un barajado fijo por cuestionario (siempre el mismo resultado).
 *  - Situaciones: la mejor respuesta rota entre C, A, D y B. Antes siempre era
 *    la A, y un candidato atento lo notaba.
 *
 * Idempotente. Un proceso que ya existe se re-apunta a sus cuestionarios SOLO
 * si nadie lo ha usado todavía (uses = 0).
 */
class EntrenadorBaloncestoSeeder extends Seeder
{
    public const AREA = 'Deportiva — Baloncesto';

    // Alias para quien ya los usaba (pruebas, vistas).
    public const COGNITIVA   = Bancos::GENERAL_COG;
    public const DISC        = Bancos::DISC_CANCHA;
    public const SITUACIONAL = Bancos::GENERAL_SIT;

    /**
     * nombre del proceso => [cargo, cognitiva, disc, situacional]
     * El cargo tiene que existir en config/cargos.php.
     */
    public const PROCESOS = [
        'Convocatoria entrenadores — Minibaloncesto' => ['Entrenador de baloncesto — Minibaloncesto', Bancos::MINI_COG, Bancos::DISC_CANCHA, Bancos::MINI_SIT],
        'Convocatoria entrenadores — Formación'      => ['Entrenador de baloncesto — Formación', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::GENERAL_SIT],
        'Convocatoria entrenadores — Competencia'    => ['Entrenador de baloncesto — Competencia', Bancos::COMP_COG, Bancos::DISC_LIDERAZGO, Bancos::COMP_SIT],
        'Convocatoria general de entrenadores'       => ['Entrenador de baloncesto — Convocatoria general', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::PROTECCION_SIT],
        'Convocatoria asistentes técnicos'           => ['Asistente técnico de baloncesto', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::EQUIPO_SIT],
        'Convocatoria preparador físico'             => ['Preparador físico', Bancos::FISICA_COG, Bancos::DISC_LIDERAZGO, Bancos::EQUIPO_SIT],
    ];

    /** Posición (0=A … 3=D) de la mejor respuesta según el número de situación. */
    private const ROTACION_SITUACION = [2, 0, 3, 1];

    public function run(): void
    {
        DB::transaction(function () {
            $ids = [];
            foreach (Bancos::cognitivas() as $nombre => $preguntas) {
                $ids[$nombre] = $this->cognitiva($nombre, $preguntas)->id;
            }
            foreach (Bancos::discs() as $nombre => $bloques) {
                $ids[$nombre] = $this->disc($nombre, $bloques)->id;
            }
            foreach (Bancos::situacionales() as $nombre => $situaciones) {
                $ids[$nombre] = $this->situacional($nombre, $situaciones)->id;
            }
            $this->procesos($ids);
        });
    }

    /**
     * Letra de la respuesta correcta de cada pregunta: 3 de cada letra en 12,
     * barajadas con una semilla fija por cuestionario.
     *
     * @return string[]
     */
    public static function letrasCorrectas(string $nombre, int $cantidad): array
    {
        $letras = [];
        for ($i = 0; $i < $cantidad; $i++) {
            $letras[] = ['A', 'B', 'C', 'D'][$i % 4];
        }
        mt_srand(crc32($nombre));
        shuffle($letras);
        mt_srand();

        return $letras;
    }

    /**
     * Letra de la mejor opción de cada situación, por cuestionario.
     *
     * @return array<string, array<int,string>> nombre => [orden => letra]
     */
    public static function mejores(): array
    {
        $mapa = [];
        foreach (Bancos::situacionales() as $nombre => $situaciones) {
            foreach ($situaciones as $i => $s) {
                $mapa[$nombre][$i + 1] = self::ordenarOpciones($s['opciones'], $i)['mejor'];
            }
        }

        return $mapa;
    }

    /** @return array{opciones: array<string, array{0:string,1:string}>, mejor: string} */
    private static function ordenarOpciones(array $opciones, int $indice): array
    {
        $mejor = collect($opciones)->search(fn ($o) => ($o[2] ?? false) === true);
        $buena = $opciones[$mejor];
        $resto = array_values(array_filter($opciones, fn ($o, $k) => $k !== $mejor, ARRAY_FILTER_USE_BOTH));

        $posicion = self::ROTACION_SITUACION[$indice % 4];
        array_splice($resto, $posicion, 0, [$buena]);

        $letras = ['A', 'B', 'C', 'D'];
        $salida = [];
        foreach ($resto as $k => $o) {
            $salida[$letras[$k]] = [$o[0], $o[1]];
        }

        return ['opciones' => $salida, 'mejor' => $letras[$posicion]];
    }

    private function cognitiva(string $nombre, array $preguntas): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', $nombre)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'cognitivo', 'activo' => true]);
        $letras = self::letrasCorrectas($nombre, count($preguntas));

        foreach ($preguntas as $i => [$enunciado, $correcta, $distractores, $categoria]) {
            $opciones = $distractores;
            $pos = ord($letras[$i]) - ord('A');
            array_splice($opciones, $pos, 0, [$correcta]);

            CognitivoPregunta::create([
                'cuestionario_id'    => $c->id,
                'orden'              => $i + 1,
                'enunciado'          => $enunciado,
                'opcion_a'           => $opciones[0],
                'opcion_b'           => $opciones[1],
                'opcion_c'           => $opciones[2],
                'opcion_d'           => $opciones[3],
                'respuesta_correcta' => $letras[$i],
                'categoria'          => $categoria,
            ]);
        }

        return $c;
    }

    private function disc(string $nombre, array $bloques): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', $nombre)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'disc', 'activo' => true]);
        foreach ($bloques as $i => $palabras) {
            $bloque = DiscBloque::create(['cuestionario_id' => $c->id, 'orden' => $i + 1]);
            foreach (['D', 'I', 'S', 'C'] as $j => $eje) {
                DiscPalabra::create([
                    'disc_bloque_id' => $bloque->id,
                    'palabra'        => $palabras[$j],
                    'eje'            => $eje,
                    'orden'          => $j + 1,
                ]);
            }
        }

        return $c;
    }

    private function situacional(string $nombre, array $situaciones): Cuestionario
    {
        if ($c = Cuestionario::where('nombre', $nombre)->first()) {
            return $c;
        }

        $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => 'situacional', 'activo' => true]);
        foreach ($situaciones as $i => $s) {
            $situacion = SituacionalSituacion::create([
                'cuestionario_id' => $c->id,
                'orden'           => $i + 1,
                'enunciado'       => $s['enunciado'],
            ]);
            foreach (self::ordenarOpciones($s['opciones'], $i)['opciones'] as $letra => [$texto, $rasgo]) {
                SituacionalOpcion::create([
                    'situacional_situacion_id' => $situacion->id,
                    'letra'                    => $letra,
                    'texto'                    => $texto,
                    'rasgo_personalidad'       => $rasgo,
                ]);
            }
        }

        return $c;
    }

    /** Sin un admin no hay quién figure como creador: se omiten y se crean desde el panel. */
    private function procesos(array $ids): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        if (! $admin) {
            return;
        }

        foreach (self::PROCESOS as $nombre => [$cargo, $cog, $disc, $sit]) {
            $cuestionarios = [
                'cuestionario_cognitivo_id'   => $ids[$cog],
                'cuestionario_disc_id'        => $ids[$disc],
                'cuestionario_situacional_id' => $ids[$sit],
            ];

            $proceso = InviteLink::where('nombre_evaluacion', $nombre)->first();
            if ($proceso) {
                if ((int) $proceso->uses === 0) {
                    $proceso->update($cuestionarios + ['cargo' => $cargo]);
                }
                continue;
            }

            InviteLink::create($cuestionarios + [
                'created_by'        => $admin->id,
                'token'             => Str::random(48),
                'cargo'             => $cargo,
                'area'              => self::AREA,
                'ruta'              => 'A',
                'nombre_evaluacion' => $nombre,
                'max_uses'          => 100,
                'uses'              => 0,
                'activo'            => true,
                'tiene_cognitivo'   => true,
                'tiene_disc'        => true,
                'tiene_situacional' => true,
                'es_interno'        => false,
            ]);
        }
    }
}
