<?php

namespace App\Services\HojasVida;

/**
 * Hechos que se verifican con reglas fijas, sin IA. Sirven para:
 *  - llenar nombre/documento/correo de las hojas de vida que llegan en lote;
 *  - dárselos al modelo como hechos YA VERIFICADOS (no tiene que adivinarlos
 *    y no ve los números reales: ver PrivacidadTexto);
 *  - decidir directamente el criterio del nombre del archivo.
 */
class ReglasHojaVida
{
    /** Palabras que delatan que una línea en mayúsculas es un título, no un nombre. */
    private const NO_ES_NOMBRE = [
        'HOJA', 'VIDA', 'PERFIL', 'PROFESIONAL', 'FORMATO', 'PRACTICA', 'PROGRAMA', 'PSICOLOGIA',
        'UNIVERSIDAD', 'CATOLICA', 'DATOS', 'PERSONALES', 'FORMACION', 'REFERENCIAS', 'EXPERIENCIA',
        'COMPLEMENTARIA', 'ACADEMICA', 'LABORAL', 'ESTUDIOS', 'CURRICULUM', 'FACULTAD', 'FIRMA',
    ];

    /**
     * @param string[] $dominiosInstitucionales
     * @return array<string, mixed>
     */
    public function hechos(string $texto, string $nombreArchivo, array $dominiosInstitucionales): array
    {
        $correos = self::correos($texto);
        $institucional = array_values(array_filter($correos, fn ($c) => self::esInstitucional($c, $dominiosInstitucionales)));
        $documento = self::documento($texto);

        return [
            'nombre_detectado'       => self::nombre($texto),
            'correos'                => count($correos),
            'correo'                 => $institucional[0] ?? ($correos[0] ?? null),
            'correo_institucional'   => $institucional !== [],
            'documento'              => $documento['numero'] ?? null,
            'documento_con_puntos'   => $documento['con_puntos'] ?? null,
            'celular'                => self::celular($texto),
            'semestre'               => self::semestre($texto),
            'nivel'                  => self::nivel($texto),
            'menciona_contrato'      => (bool) preg_match('/contrato\s+de\s+aprendizaje/iu', $texto),
            'nombre_archivo_valido'  => self::nombreArchivoValido($nombreArchivo),
            'perfil'                 => self::perfil($texto),
        ];
    }

    /** Caracteres por línea de un párrafo en hoja carta, Arial 10-11, márgenes normales. */
    private const CARACTERES_POR_LINEA = 90;

    /**
     * Extensión del perfil profesional (el instructivo pide 9 a 12 líneas en
     * 2 o 3 párrafos). En el texto extraído de un Word cada párrafo es UNA
     * línea, así que contar saltos de línea daría 3 "líneas" para un perfil
     * correcto: se estima la extensión real por caracteres.
     *
     * @return array{parrafos: int, lineas: int, caracteres: int}|null
     */
    public static function perfil(string $texto): ?array
    {
        $lineas = preg_split('/\R/u', $texto) ?: [];
        $inicio = null;
        foreach ($lineas as $i => $l) {
            if (preg_match('/^\s*(describa\s+el\s+)?perfil(\s+profesional)?\s*:?\s*$/iu', $l)) {
                $inicio = $i + 1;
                break;
            }
        }
        if ($inicio === null) {
            return null;
        }

        $parrafos = [];
        for ($i = $inicio; $i < count($lineas); $i++) {
            $l = trim($lineas[$i]);
            if ($l === '') {
                continue;
            }
            // Fin de la sección: un título u otro bloque del formato.
            if (preg_match('/^(datos\s+personales|formaci[oó]n|documento|experiencia|referencias|estudios|nombre\s+completo)\b/iu', $l)
                || (mb_strtoupper($l) === $l && str_word_count(strtr($l, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N'])) <= 6 && ! preg_match('/[.,]$/', $l))) {
                break;
            }
            $parrafos[] = $l;
        }
        if ($parrafos === []) {
            return null;
        }

        // En un PDF cada línea VISUAL es una línea del texto: se rearman los
        // párrafos uniendo líneas hasta un punto final (en un Word ya vienen así).
        $unidos = [];
        $actual = '';
        foreach ($parrafos as $l) {
            $actual = $actual === '' ? $l : $actual . ' ' . $l;
            if (preg_match('/[.:]$/u', $l)) {
                $unidos[] = $actual;
                $actual = '';
            }
        }
        if ($actual !== '') {
            $unidos[] = $actual;
        }

        return [
            'parrafos'   => count($unidos),
            'lineas'     => array_sum(array_map(fn ($p) => (int) ceil(mb_strlen($p) / self::CARACTERES_POR_LINEA), $unidos)),
            'caracteres' => array_sum(array_map('mb_strlen', $unidos)),
        ];
    }

    /** @return string[] */
    public static function correos(string $texto): array
    {
        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $texto, $m);

        return array_values(array_unique(array_map('mb_strtolower', $m[0])));
    }

    public static function esInstitucional(string $correo, array $dominios): bool
    {
        $dominio = mb_strtolower((string) substr(strrchr($correo, '@') ?: '', 1));
        foreach ($dominios as $d) {
            $d = mb_strtolower(trim($d));
            if ($d !== '' && ($dominio === $d || str_ends_with($dominio, '.' . $d))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Número tras "C.C", "cédula", "documento de identidad"… El instructivo lo
     * pide sin puntos ni comas: se informa si los tiene.
     *
     * @return array{numero: string, con_puntos: bool}|null
     */
    public static function documento(string $texto): ?array
    {
        $etiqueta = '(?:c\.?\s?c\.?|c[eé]dula(?:\s+de\s+ciudadan[ií]a)?|documento(?:\s+de\s+identidad)?|identificaci[oó]n|n[uú]mero\s+de\s+documento)';
        if (! preg_match('/' . $etiqueta . '\s*(?:n[oº°]\.?|#)?\s*[:.\-]?\s*((?:\d[\d.,\s]{5,14}\d))/iu', $texto, $m)) {
            return null;
        }
        $crudo = trim($m[1]);
        $numero = preg_replace('/\D/', '', $crudo);
        if (strlen($numero) < 6 || strlen($numero) > 12) {
            return null;
        }

        return ['numero' => $numero, 'con_puntos' => (bool) preg_match('/[.,]/', $crudo)];
    }

    /** Celular colombiano: 10 dígitos que empiezan por 3 (con o sin +57 y separadores). */
    public static function celular(string $texto): ?string
    {
        if (preg_match('/(?<!\d)(?:\+?57[\s\-]?)?(3\d{2})[\s\-.]?(\d{3})[\s\-.]?(\d{4})(?!\d)/', $texto, $m)) {
            return $m[1] . $m[2] . $m[3];
        }

        return null;
    }

    /** "Semestre a cursar: 9" → 9. Si lo escribió en letras o romano, null. */
    public static function semestre(string $texto): ?int
    {
        if (preg_match('/semestre(?:\s+(?:a|que\s+va\s+a)\s+cursar)?\s*[:\-]?\s*(\d{1,2})\b/iu', $texto, $m)) {
            $n = (int) $m[1];
            return $n >= 1 && $n <= 12 ? $n : null;
        }

        return null;
    }

    /**
     * "Nivel de práctica: II" → ['valor' => 'II', 'romano' => true].
     * Si lo escribió en arábigo ("Nivel 1") se informa, porque el instructivo
     * lo pide en romano.
     *
     * @return array{valor: string, romano: bool}|null
     */
    public static function nivel(string $texto): ?array
    {
        if (preg_match('/nivel(?:\s+de\s+(?:la\s+)?pr[aá]ctica)?\s*[:\-]?\s*(I{1,3}|IV|1|2|3)\b/iu', $texto, $m)) {
            $valor = mb_strtoupper($m[1]);
            return ['valor' => $valor, 'romano' => ! ctype_digit($valor)];
        }

        return null;
    }

    /**
     * "HV. APELLIDOS NOMBRES (2026-2)" con o sin la fecha de envío al final
     * ("… (2026-2)- 2026-08-28" o "… (2026-2) 2026-08-28"), en mayúsculas.
     */
    public static function nombreArchivoValido(string $nombreArchivo): bool
    {
        $base = pathinfo($nombreArchivo, PATHINFO_FILENAME);

        return (bool) preg_match(
            '/^HV\.?\s+[A-ZÁÉÍÓÚÜÑ][A-ZÁÉÍÓÚÜÑ ,]+\s*\(\d{4}\s*-\s*[12]\)(?:\s*-?\s*\d{4}-\d{2}-\d{2})?\s*$/u',
            $base
        );
    }

    /**
     * Primera línea que parezca un nombre: 2 a 6 palabras en mayúsculas, sin
     * números ni palabras de título ("HOJA DE VIDA", "PERFIL PROFESIONAL"…).
     */
    public static function nombre(string $texto): ?string
    {
        foreach (array_slice(preg_split('/\R/u', $texto) ?: [], 0, 25) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if ($linea === '' || preg_match('/\d/', $linea)) {
                continue;
            }
            // Quita una etiqueta delante: "Nombre completo: JUAN …".
            $linea = trim(preg_replace('/^nombres?(\s+completo)?\s*:\s*/iu', '', $linea));
            $palabras = explode(' ', $linea);
            if (count($palabras) < 2 || count($palabras) > 6) {
                continue;
            }
            if (mb_strtoupper($linea) !== $linea || ! preg_match('/^[\p{Lu}\s.\'-]+$/u', $linea)) {
                continue;
            }
            $sinTildes = strtr($linea, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
            if (array_intersect(explode(' ', $sinTildes), self::NO_ES_NOMBRE) !== []) {
                continue;
            }

            return $linea;
        }

        return null;
    }
}
