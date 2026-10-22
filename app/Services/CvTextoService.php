<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;

/**
 * Extrae el texto plano de un CV almacenado (disco 'local') para que la IA pueda
 * analizar la experiencia del candidato. Soporta PDF (texto), DOCX y .doc (best-effort).
 * Devuelve null si no se puede extraer (p. ej. PDF escaneado/imagen).
 */
class CvTextoService
{
    private const MAX_CHARS = 6000;

    /** Tope del XML descomprimido de un .docx (una HV real pesa unos cientos de KB). */
    public const MAX_XML_BYTES = 20 * 1024 * 1024;

    public function extraer(?string $path, ?int $maxCaracteres = null): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $full = Storage::disk('local')->path($path);
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        try {
            $texto = match ($ext) {
                'pdf'        => $this->desdePdf($full),
                'docx'       => $this->desdeDocx($full),
                'doc'        => $this->desdeDocBinario($full),
                default      => null,
            };
        } catch (\Throwable $e) {
            Log::warning('CvTextoService: no se pudo extraer CV — ' . $e->getMessage());
            return null;
        }

        if (! $texto) {
            return null;
        }

        $texto = trim(preg_replace('/[ \t]+/u', ' ', preg_replace('/\R+/u', "\n", $texto)));
        return $texto === '' ? null : mb_substr($texto, 0, $maxCaracteres ?? self::MAX_CHARS);
    }

    private function desdePdf(string $full): ?string
    {
        return self::lectorPdf()->parseFile($full)->getText();
    }

    /**
     * Lector de PDF con tope de descompresión: un PDF de 10 MB puede traer un
     * flujo que se infla a varios GB (bomba de descompresión) y tumbar PHP.
     */
    public static function lectorPdf(): PdfParser
    {
        $config = new \Smalot\PdfParser\Config();
        $config->setDecodeMemoryLimit(self::MAX_XML_BYTES * 2);   // 40 MB por flujo

        return new PdfParser([], $config);
    }

    private function desdeDocx(string $full): ?string
    {
        $zip = new \ZipArchive();
        if ($zip->open($full) !== true) {
            return null;
        }
        // Un .docx es un ZIP: uno malicioso puede pesar poco comprimido y gigas
        // descomprimido. Se mira el tamaño real antes de leerlo.
        $info = $zip->statName('word/document.xml');
        if (! $info || $info['size'] > self::MAX_XML_BYTES) {
            $zip->close();
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            return null;
        }
        // Convertir fin de párrafo/salto en saltos de línea y quitar etiquetas XML.
        // Las hojas de vida en formato institucional van en TABLAS: el fin de
        // celda se vuelve un separador, si no "Nombre:" y "JUAN" quedan pegados.
        $xml = preg_replace('/<\/w:tc>/', "\t", $xml);
        $xml = preg_replace('/<\/w:tr>/', "\n", $xml);
        $xml = preg_replace('/<w:tab\s*\/>/', "\t", $xml);
        $xml = preg_replace('/<\/w:p>/', "\n", $xml);
        $xml = preg_replace('/<w:br\s*\/?>/', "\n", $xml);
        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** .doc (binario antiguo): extracción cruda de texto imprimible. */
    private function desdeDocBinario(string $full): ?string
    {
        $raw = @file_get_contents($full);
        if ($raw === false) {
            return null;
        }
        $txt = preg_replace('/[^\P{C}\n]+/u', ' ', $raw); // quita caracteres de control salvo saltos
        return is_string($txt) ? $txt : null;
    }
}
