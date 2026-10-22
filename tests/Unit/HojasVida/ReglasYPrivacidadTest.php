<?php

namespace Tests\Unit\HojasVida;

use App\Services\HojasVida\ExtractorHojaVida;
use App\Services\HojasVida\PrivacidadTexto;
use App\Services\HojasVida\ReglasHojaVida as R;
use Tests\TestCase;

class ReglasYPrivacidadTest extends TestCase
{
    private const HV = <<<TXT
    HOJA DE VIDA
    LAURA MARCELA GÓMEZ RESTREPO
    Perfil profesional
    Estudiante de Psicología de noveno semestre…
    Documento de identidad: 1.036.555.444
    Celular: 300 123 4567
    E-Mail: laura.gomez@amigo.edu.co
    Semestre a cursar: 9
    Nivel de Práctica: II
    ¿Ha firmado anteriormente un Contrato de Aprendizaje? Sí___ No_X_
    Universitarios: Universidad Católica Luis Amigó — 8 semestre de Psicología, 2022-07-15 – en curso
    Taller de primeros auxilios psicológicos, 20 horas, 2021-2022
    TXT;

    public function test_detecta_los_hechos_del_instructivo(): void
    {
        $h = (new R())->hechos(self::HV, 'HV. GOMEZ RESTREPO LAURA MARCELA (2026-2).docx', ['amigo.edu.co']);

        $this->assertSame('LAURA MARCELA GÓMEZ RESTREPO', $h['nombre_detectado']);
        $this->assertTrue($h['correo_institucional']);
        $this->assertSame('laura.gomez@amigo.edu.co', $h['correo']);
        $this->assertSame('1036555444', $h['documento']);
        $this->assertTrue($h['documento_con_puntos'], 'el instructivo lo pide sin puntos');
        $this->assertSame('3001234567', $h['celular']);
        $this->assertSame(9, $h['semestre']);
        $this->assertSame(['valor' => 'II', 'romano' => true], $h['nivel']);
        $this->assertTrue($h['menciona_contrato']);
        $this->assertTrue($h['nombre_archivo_valido']);
    }

    public function test_nivel_en_arabigo_y_correo_personal_se_informan(): void
    {
        $h = (new R())->hechos("JUAN PÉREZ\nNivel de práctica: 1\njuan@gmail.com\nC.C 1036555444", 'cv juan.pdf', ['amigo.edu.co']);

        $this->assertSame(['valor' => '1', 'romano' => false], $h['nivel']);
        $this->assertFalse($h['correo_institucional']);
        $this->assertFalse($h['documento_con_puntos']);
        $this->assertFalse($h['nombre_archivo_valido']);
    }

    /**
     * Regresión de la corrida real: en el texto de un Word cada párrafo es una
     * línea, y la IA contaba 3 "líneas" en un perfil de 3 párrafos largos.
     */
    public function test_estima_las_lineas_reales_del_perfil(): void
    {
        $parrafo = str_repeat('palabra ', 34) . 'fin.';   // ≈ 276 caracteres → 4 líneas
        $texto = "LAURA GÓMEZ\nPERFIL PROFESIONAL\n{$parrafo}\n{$parrafo}\n{$parrafo}\nDATOS PERSONALES\nDocumento de identidad: 1";

        $perfil = R::perfil($texto);
        $this->assertSame(3, $perfil['parrafos']);
        $this->assertSame(12, $perfil['lineas']);

        // El mismo perfil sacado de un PDF: cada línea visual es una línea.
        $visual = implode("\n", str_split(str_repeat('palabra ', 34) . 'fin.', 80));
        $pdf = R::perfil("PERFIL PROFESIONAL\n{$visual}\n{$visual}\n{$visual}\nDATOS PERSONALES");
        $this->assertSame(3, $pdf['parrafos']);
        $this->assertSame(12, $pdf['lineas'], 'igual que en el Word');

        $this->assertNull(R::perfil("Sin sección de perfil\nDocumento: 1"));
    }

    public function test_nombre_de_archivo_del_instructivo(): void
    {
        $this->assertTrue(R::nombreArchivoValido('HV. PEREZ GOMEZ MARIA JOSE (2026-2).docx'));
        $this->assertTrue(R::nombreArchivoValido('HV. PEREZ GOMEZ MARIA JOSE (2026-2)- 2026-08-28.pdf'));
        $this->assertFalse(R::nombreArchivoValido('hoja de vida lucrecia.pdf'));
        $this->assertFalse(R::nombreArchivoValido('HV. Perez Maria (2026-2).pdf'), 'en mayúscula sostenida');
    }

    public function test_enmascara_contacto_y_respeta_fechas(): void
    {
        $t = PrivacidadTexto::enmascarar(self::HV . "\nReferencia: tel (604) 4487666 · 3109876543");

        // Correos y números de contacto fuera; el dominio y el formato se conservan.
        $this->assertStringNotContainsString('laura.gomez', $t);
        $this->assertStringContainsString('[correo @amigo.edu.co]', $t);
        $this->assertStringNotContainsString('1.036.555.444', $t);
        $this->assertStringContainsString('[número de 10 dígitos, escrito con puntos]', $t);
        $this->assertStringNotContainsString('300 123 4567', $t);
        $this->assertStringNotContainsString('4487666', $t);
        $this->assertStringNotContainsString('3109876543', $t);

        // Las fechas, rangos de años y horas no se tocan.
        $this->assertStringContainsString('2022-07-15', $t);
        $this->assertStringContainsString('2021-2022', $t);
        $this->assertStringContainsString('20 horas', $t);
        $this->assertStringContainsString('Semestre a cursar: 9', $t);
    }

    public function test_elige_la_foto_y_detecta_la_firma_por_proporcion(): void
    {
        $img = fn ($w, $h, $pos) => ['bytes' => 'x', 'mime' => 'image/png', 'ancho' => $w, 'alto' => $h, 'posicion' => $pos];

        $imagenes = [
            $img(900, 150, 0.0),   // logo horizontal arriba: no es foto
            $img(300, 400, 0.05),  // retrato arriba: la foto
            $img(500, 160, 0.95),  // ancha y baja al final: firma
        ];

        $foto = ExtractorHojaVida::elegirFoto($imagenes);
        $this->assertSame([300, 400], [$foto['ancho'], $foto['alto']]);
        $this->assertTrue(ExtractorHojaVida::hayFirma($imagenes));
        $this->assertNull(ExtractorHojaVida::elegirFoto([$img(900, 150, 0.0)]));
    }

    /**
     * Regresión: smalot entrega las imágenes de un PDF sin decodificar
     * (ASCII85 + Flate/DCT) y las fotos de los PDF no se encontraban.
     */
    public function test_decodifica_los_filtros_de_imagen_de_un_pdf(): void
    {
        // Ejemplo clásico de ASCII85.
        $this->assertSame('Man ', ExtractorHojaVida::decodificarFlujo('9jqo^~>', ['ASCII85Decode']));

        // Dos filas de 3 píxeles grises con predictor PNG: "Sub" (1) y "Up" (2).
        $codificado = chr(1) . chr(10) . chr(10) . chr(10)   // 10, 20, 30
                    . chr(2) . chr(5) . chr(5) . chr(5);     // 15, 25, 35
        $pixeles = ExtractorHojaVida::decodificarFlujo(gzcompress($codificado), ['FlateDecode'],
            ['Predictor' => 15, 'Colors' => 1, 'BitsPerComponent' => 8, 'Columns' => 3]);
        $this->assertSame([10, 20, 30, 15, 25, 35], array_values(unpack('C*', $pixeles)));

        // JPEG: se devuelve tal cual; si no lo es, nada.
        $this->assertSame("\xFF\xD8\xFF\xE0jpeg", ExtractorHojaVida::decodificarFlujo("\xFF\xD8\xFF\xE0jpeg", ['DCTDecode']));
        $this->assertNull(ExtractorHojaVida::decodificarFlujo('basura', ['DCTDecode']));
        $this->assertNull(ExtractorHojaVida::decodificarFlujo('x', ['JPXDecode']));
    }

    public function test_la_descompresion_de_un_pdf_tiene_tope(): void
    {
        $bomba = gzcompress(str_repeat("\0", 5 * 1024 * 1024));   // 5 MB que comprimidos son KB
        $this->assertNull(ExtractorHojaVida::inflarConTope($bomba, 1024 * 1024), 'se pasó del tope');
        $this->assertSame(5 * 1024 * 1024, strlen(ExtractorHojaVida::inflarConTope($bomba, 6 * 1024 * 1024)));
        $this->assertFalse(ExtractorHojaVida::inflarConTope('no es zlib', 1024));
        // Y el filtro Flate de un PDF la respeta.
        $this->assertNull(ExtractorHojaVida::decodificarFlujo(gzcompress(str_repeat('a', 41 * 1024 * 1024)), ['FlateDecode']));
    }

    public function test_fondo_de_la_foto(): void
    {
        $foto = function (int $r, int $g, int $b): string {
            $im = imagecreatetruecolor(120, 150);
            imagefill($im, 0, 0, imagecolorallocate($im, $r, $g, $b));
            // Una "persona" al centro, que no debe confundir el fondo.
            imagefilledrectangle($im, 35, 30, 85, 150, imagecolorallocate($im, 60, 40, 30));
            ob_start(); imagepng($im); imagedestroy($im);
            return (string) ob_get_clean();
        };

        $this->assertSame('blanco', ExtractorHojaVida::fondoDeFoto($foto(250, 250, 250))['fondo']);
        $this->assertSame('azul', ExtractorHojaVida::fondoDeFoto($foto(40, 90, 200))['fondo']);
        $this->assertSame('otro', ExtractorHojaVida::fondoDeFoto($foto(200, 60, 40))['fondo']);
    }
}
