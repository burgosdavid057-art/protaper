<?php

namespace App\Services\HojasVida;

use App\Services\CvTextoService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Saca de una hoja de vida (PDF o DOCX en el disco privado `local`):
 *  - el texto, para que lo lea el modelo;
 *  - las imágenes incrustadas, para encontrar la FOTO (el instructivo exige
 *    una foto formal) y una posible FIRMA (imagen ancha y baja al final).
 *
 * Todo es best-effort: si algo no se puede leer se devuelve vacío y el
 * criterio correspondiente queda "no verificable" en vez de reventar.
 */
class ExtractorHojaVida
{
    public function __construct(private CvTextoService $cv) {}

    /**
     * @return array{
     *   texto: ?string,
     *   imagenes: int,
     *   foto: ?array{bytes: string, mime: string, ancho: int, alto: int},
     *   firma: bool,
     * }
     */
    public function extraer(string $path, int $maxCaracteres): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $texto = $this->cv->extraer($path, $maxCaracteres);

        try {
            $imagenes = match ($ext) {
                'docx'  => $this->imagenesDocx(Storage::disk('local')->path($path)),
                'pdf'   => $this->imagenesPdf(Storage::disk('local')->path($path)),
                default => [],
            };
        } catch (\Throwable $e) {
            Log::warning('ExtractorHojaVida: no se pudieron leer las imágenes — ' . $e->getMessage());
            $imagenes = [];
        }

        return [
            'texto'    => $texto,
            'imagenes' => count($imagenes),
            'foto'     => self::elegirFoto($imagenes),
            'firma'    => self::hayFirma($imagenes),
        ];
    }

    /**
     * La foto es la imagen más arriba con forma de retrato o cuadrada y de un
     * tamaño razonable. Los logos institucionales son horizontales y las firmas
     * anchas y bajas: quedan por fuera por proporción.
     *
     * @param list<array{bytes: string, mime: string, ancho: int, alto: int, posicion: float}> $imagenes
     */
    public static function elegirFoto(array $imagenes): ?array
    {
        $candidatas = array_filter($imagenes, function (array $i) {
            $proporcion = $i['ancho'] / max(1, $i['alto']);
            return $i['ancho'] >= 60 && $i['alto'] >= 60 && $proporcion >= 0.55 && $proporcion <= 1.3;
        });
        if ($candidatas === []) {
            return null;
        }
        usort($candidatas, fn ($a, $b) => [$a['posicion'], -$a['ancho'] * $a['alto']] <=> [$b['posicion'], -$b['ancho'] * $b['alto']]);
        $foto = $candidatas[0];

        return ['bytes' => $foto['bytes'], 'mime' => $foto['mime'], 'ancho' => $foto['ancho'], 'alto' => $foto['alto']];
    }

    /** Una imagen ancha y baja en la parte final del documento parece una firma. */
    public static function hayFirma(array $imagenes): bool
    {
        foreach ($imagenes as $i) {
            $proporcion = $i['ancho'] / max(1, $i['alto']);
            if ($proporcion >= 1.6 && $i['alto'] <= 400 && $i['posicion'] >= 0.5) {
                return true;
            }
        }

        return false;
    }

    /**
     * Imágenes del CUERPO del documento (no las del encabezado, donde va el
     * logo de la universidad), en el orden en que aparecen.
     */
    private function imagenesDocx(string $full): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($full) !== true) {
            return [];
        }

        try {
            // Tamaños reales antes de leer (bomba zip): ver CvTextoService.
            $tam = fn (string $n) => ($s = $zip->statName($n)) ? (int) $s['size'] : PHP_INT_MAX;
            if ($tam('word/document.xml') > CvTextoService::MAX_XML_BYTES || $tam('word/_rels/document.xml.rels') > 2 * 1024 * 1024) {
                return [];
            }
            $rels = (string) $zip->getFromName('word/_rels/document.xml.rels');
            $doc  = (string) $zip->getFromName('word/document.xml');
            if ($rels === '' || $doc === '') {
                return [];
            }

            // rId => archivo de la imagen.
            $destinos = [];
            preg_match_all('/<Relationship\b[^>]*>/i', $rels, $m);
            foreach ($m[0] as $rel) {
                if (! preg_match('/Type="[^"]*\/image"/i', $rel)) {
                    continue;
                }
                if (preg_match('/Id="([^"]+)"/', $rel, $id) && preg_match('/Target="([^"]+)"/', $rel, $t)) {
                    $destinos[$id[1]] = self::rutaEnZip($t[1]);
                }
            }

            // Referencias en orden: DrawingML (r:embed) y VML antiguo (r:id en v:imagedata).
            preg_match_all('/(?:r:embed|<v:imagedata\b[^>]*\br:id)="([^"]+)"/', $doc, $refs, PREG_OFFSET_CAPTURE);
            $largo = max(1, strlen($doc));
            $vistas = [];
            $imagenes = [];
            foreach ($refs[1] as [$rid, $offset]) {
                if (isset($vistas[$rid]) || ! isset($destinos[$rid])) {
                    continue;
                }
                $vistas[$rid] = true;
                if ($tam($destinos[$rid]) > 15 * 1024 * 1024) {
                    continue;
                }
                $bytes = $zip->getFromName($destinos[$rid]);
                if ($bytes === false) {
                    continue;
                }
                if ($info = self::infoImagen($bytes)) {
                    $imagenes[] = $info + ['bytes' => $bytes, 'posicion' => $offset / $largo];
                }
            }

            return $imagenes;
        } finally {
            $zip->close();
        }
    }

    /** "media/image1.png" o "../media/x.png" relativos a word/. */
    private static function rutaEnZip(string $target): string
    {
        $target = ltrim($target, '/');
        if (str_starts_with($target, 'word/')) {
            return $target;
        }
        $partes = [];
        foreach (explode('/', 'word/' . $target) as $p) {
            if ($p === '..') {
                array_pop($partes);
            } elseif ($p !== '.' && $p !== '') {
                $partes[] = $p;
            }
        }

        return implode('/', $partes);
    }

    /**
     * Imágenes de un PDF. Las JPEG (DCTDecode) salen tal cual; las de mapa de
     * bits (FlateDecode, 8 bits, RGB o gris) se rearman con GD. Las demás
     * (CMYK, JPEG2000, con predictores) se omiten.
     */
    private function imagenesPdf(string $full): array
    {
        $pdf = CvTextoService::lectorPdf()->parseFile($full);
        $objetos = $pdf->getObjectsByType('XObject', 'Image');
        $total = max(1, count($objetos));
        $imagenes = [];
        $i = 0;

        foreach ($objetos as $obj) {
            $posicion = $i++ / $total;
            $det = $obj->getDetails();
            $filtros = array_values((array) ($det['Filter'] ?? []));
            $parametros = $det['DecodeParms'] ?? null;
            // smalot entrega el flujo de las imágenes SIN decodificar (ASCII85,
            // Flate…): se decodifica aquí hasta llegar al JPEG o a los píxeles.
            $contenido = self::decodificarFlujo((string) $obj->getContent(), $filtros, is_array($parametros) ? $parametros : []);
            if ($contenido === null || $contenido === '' || strlen($contenido) > 40 * 1024 * 1024) {
                continue;
            }

            if (in_array('DCTDecode', $filtros, true)) {
                if ($info = self::infoImagen($contenido)) {
                    $imagenes[] = $info + ['bytes' => $contenido, 'posicion' => $posicion];
                }
                continue;
            }

            $png = self::mapaDeBitsAPng(
                $contenido,
                (int) ($det['Width'] ?? 0),
                (int) ($det['Height'] ?? 0),
                (int) ($det['BitsPerComponent'] ?? 8),
                $det['ColorSpace'] ?? null,
            );
            if ($png && ($info = self::infoImagen($png))) {
                $imagenes[] = $info + ['bytes' => $png, 'posicion' => $posicion];
            }
        }

        return $imagenes;
    }

    /**
     * Aplica los filtros de un flujo de imagen de PDF en orden, hasta que
     * queden bytes JPEG (DCTDecode se deja tal cual) o píxeles crudos. Si un
     * filtro parece ya aplicado (según el lector de PDF), se salta.
     *
     * @param string[] $filtros
     */
    public static function decodificarFlujo(string $datos, array $filtros, array $parametros = []): ?string
    {
        foreach ($filtros as $filtro) {
            switch ($filtro) {
                case 'ASCII85Decode':
                case 'A85':
                    if (preg_match('/^[\s!-uz]*(~>)?\s*$/', $datos)) {
                        $datos = self::ascii85($datos);
                        if ($datos === null) {
                            return null;
                        }
                    }
                    break;
                case 'ASCIIHexDecode':
                case 'AHx':
                    if (preg_match('/^[\s0-9A-Fa-f]*>?\s*$/', $datos)) {
                        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $datos);
                        $datos = (string) hex2bin(strlen($hex) % 2 ? $hex . '0' : $hex);
                    }
                    break;
                case 'FlateDecode':
                case 'Fl':
                    $inflado = self::inflarConTope($datos, 40 * 1024 * 1024);
                    if ($inflado === null) {
                        // Se pasó del tope: posible bomba de descompresión.
                        return null;
                    }
                    if ($inflado === false) {
                        // No es zlib: puede venir ya inflado por el lector de PDF.
                        break;
                    }
                    $datos = self::quitarPredictor($inflado, $parametros);
                    if ($datos === null) {
                        return null;
                    }
                    break;
                case 'DCTDecode':
                case 'DCT':
                    // JPEG: es el formato final.
                    return str_starts_with($datos, "\xFF\xD8") ? $datos : null;
                default:
                    // JPX, JBIG2, CCITT…: no se rearman.
                    return null;
            }
        }

        return $datos;
    }

    /**
     * Inflate (zlib) por partes, cortando si la salida pasa del tope: así una
     * bomba de descompresión no llega a ocupar la memoria.
     *
     * @return string|false|null  false si no es un flujo zlib válido; null si
     *                            se pasa del tope.
     */
    public static function inflarConTope(string $datos, int $tope): string|false|null
    {
        $ctx = @inflate_init(ZLIB_ENCODING_DEFLATE);
        if ($ctx === false) {
            return false;
        }
        $salida = '';
        $largo = strlen($datos);
        for ($i = 0; $i < $largo; $i += 8192) {
            $parte = @inflate_add($ctx, substr($datos, $i, 8192), $i + 8192 >= $largo ? ZLIB_FINISH : ZLIB_SYNC_FLUSH);
            if ($parte === false) {
                return false;
            }
            $salida .= $parte;
            if (strlen($salida) > $tope) {
                return null;
            }
        }

        return $salida;
    }

    private static function ascii85(string $datos): ?string
    {
        $datos = preg_replace('/\s+/', '', $datos);
        if (str_ends_with($datos, '~>')) {
            $datos = substr($datos, 0, -2);
        }
        $salida = '';
        $grupo = [];
        $n = strlen($datos);
        for ($i = 0; $i < $n; $i++) {
            $c = $datos[$i];
            if ($c === 'z' && $grupo === []) {
                $salida .= "\0\0\0\0";
                continue;
            }
            $v = ord($c) - 33;
            if ($v < 0 || $v > 84) {
                return null;
            }
            $grupo[] = $v;
            if (count($grupo) === 5) {
                $num = 0;
                foreach ($grupo as $g) {
                    $num = $num * 85 + $g;
                }
                $salida .= pack('N', $num);
                $grupo = [];
            }
        }
        if ($grupo !== []) {
            $faltan = 5 - count($grupo);
            $grupo = array_pad($grupo, 5, 84);
            $num = 0;
            foreach ($grupo as $g) {
                $num = $num * 85 + $g;
            }
            $salida .= substr(pack('N', $num), 0, 4 - $faltan);
        }

        return $salida;
    }

    /**
     * Deshace el predictor PNG (Predictor ≥ 10) de un flujo Flate: Word y
     * otros generadores lo usan en imágenes de mapa de bits.
     */
    private static function quitarPredictor(string $datos, array $p): ?string
    {
        $predictor = (int) ($p['Predictor'] ?? 1);
        if ($predictor < 10) {
            return $datos;
        }
        $colores = max(1, (int) ($p['Colors'] ?? 1));
        $bits = max(1, (int) ($p['BitsPerComponent'] ?? 8));
        $columnas = max(1, (int) ($p['Columns'] ?? 1));
        $bpp = max(1, intdiv($colores * $bits, 8));
        $ancho = intdiv($columnas * $colores * $bits + 7, 8);

        $salida = '';
        $anterior = str_repeat("\0", $ancho);
        $largo = strlen($datos);
        // Cada fila: 1 byte con el tipo de filtro + $ancho bytes de datos.
        for ($pos = 0; $pos < $largo; $pos += $ancho + 1) {
            $tipo = ord($datos[$pos]);
            $fila = substr($datos, $pos + 1, $ancho);
            if (strlen($fila) < $ancho) {
                break;
            }
            $actual = '';
            for ($i = 0; $i < $ancho; $i++) {
                $x = ord($fila[$i]);
                $a = $i >= $bpp ? ord($actual[$i - $bpp]) : 0;
                $b = ord($anterior[$i]);
                $c = $i >= $bpp ? ord($anterior[$i - $bpp]) : 0;
                $v = match ($tipo) {
                    0 => $x,
                    1 => $x + $a,
                    2 => $x + $b,
                    3 => $x + intdiv($a + $b, 2),
                    4 => $x + self::paeth($a, $b, $c),
                    default => null,
                };
                if ($v === null) {
                    return null;
                }
                $actual .= chr($v & 0xFF);
            }
            $salida .= $actual;
            $anterior = $actual;
        }

        return $salida;
    }

    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
    }

    private static function mapaDeBitsAPng(string $datos, int $ancho, int $alto, int $bits, mixed $espacio): ?string
    {
        if ($bits !== 8 || $ancho < 1 || $alto < 1 || $ancho * $alto > 4_000_000) {
            return null;
        }
        $canales = match (true) {
            strlen($datos) === $ancho * $alto * 3 => 3,
            strlen($datos) === $ancho * $alto     => 1,
            default                               => 0,
        };
        // CMYK u otros: el largo no cuadra con RGB ni gris.
        if ($canales === 0 || (is_string($espacio) && str_contains($espacio, 'CMYK'))) {
            return null;
        }

        $img = imagecreatetruecolor($ancho, $alto);
        $p = 0;
        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                if ($canales === 3) {
                    $color = (ord($datos[$p]) << 16) | (ord($datos[$p + 1]) << 8) | ord($datos[$p + 2]);
                    $p += 3;
                } else {
                    $g = ord($datos[$p++]);
                    $color = ($g << 16) | ($g << 8) | $g;
                }
                imagesetpixel($img, $x, $y, $color);
            }
        }
        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** @return array{mime: string, ancho: int, alto: int}|null */
    private static function infoImagen(string $bytes): ?array
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp'], true)) {
            return null;
        }

        return ['mime' => $info['mime'], 'ancho' => (int) $info[0], 'alto' => (int) $info[1]];
    }

    /**
     * Fondo de la foto, mirando el marco exterior (el 8 % de cada borde): el
     * instructivo pide fondo blanco o azul.
     *
     * @return array{fondo: string, uniforme: bool}  fondo: blanco | azul | otro
     */
    public static function fondoDeFoto(string $bytes): ?array
    {
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        // Se reduce a 60 px de ancho: suficiente para el color de fondo y rápido.
        $chica = imagescale($img, 60);
        imagedestroy($img);
        if (! $chica) {
            return null;
        }
        $w = imagesx($chica);
        $h = imagesy($chica);
        $borde = max(1, (int) round(min($w, $h) * 0.08));

        $muestras = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                // Lados y franja superior; la de abajo suele ser ropa, no fondo.
                if ($x < $borde || $x >= $w - $borde || $y < $borde) {
                    $c = imagecolorat($chica, $x, $y);
                    $muestras[] = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                }
            }
        }
        imagedestroy($chica);
        if ($muestras === []) {
            return null;
        }

        $n = count($muestras);
        $media = [0, 0, 0];
        foreach ($muestras as $m) {
            foreach ([0, 1, 2] as $k) {
                $media[$k] += $m[$k] / $n;
            }
        }
        $varianza = 0.0;
        foreach ($muestras as $m) {
            $varianza += (($m[0] - $media[0]) ** 2 + ($m[1] - $media[1]) ** 2 + ($m[2] - $media[2]) ** 2) / (3 * $n);
        }
        [$r, $g, $b] = $media;

        $fondo = match (true) {
            min($r, $g, $b) >= 195 && max($r, $g, $b) - min($r, $g, $b) <= 30 => 'blanco',
            $b >= $r + 25 && $b >= $g + 5                                     => 'azul',
            default                                                           => 'otro',
        };

        return ['fondo' => $fondo, 'uniforme' => sqrt($varianza) <= 28];
    }
}
