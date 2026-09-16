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

    public function extraer(?string $path): ?string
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
        return $texto === '' ? null : mb_substr($texto, 0, self::MAX_CHARS);
    }

    private function desdePdf(string $full): ?string
    {
        return (new PdfParser())->parseFile($full)->getText();
    }

    private function desdeDocx(string $full): ?string
    {
        $zip = new \ZipArchive();
        if ($zip->open($full) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            return null;
        }
        // Convertir fin de párrafo/salto en saltos de línea y quitar etiquetas XML.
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
