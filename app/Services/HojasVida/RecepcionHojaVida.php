<?php

namespace App\Services\HojasVida;

use App\Models\Convocatoria;
use App\Models\HojaVida;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda una hoja de vida recibida (en lote o por el link) en el disco
 * privado. La validación de tipo/tamaño la hace el controlador con las reglas
 * de `reglasArchivo()`; aquí se revisa además que el CONTENIDO sea de verdad
 * un PDF o un Word (un ejecutable renombrado a .pdf no pasa) y se detectan
 * duplicados por huella del archivo.
 */
class RecepcionHojaVida
{
    /** Reglas de validación del archivo (las mismas en lote y por link). */
    public static function reglasArchivo(): array
    {
        $exts = (array) config('hojas_vida.archivo.extensiones', ['pdf', 'docx']);

        return [
            'required', 'file',
            'mimes:' . implode(',', $exts),
            'max:' . (int) config('hojas_vida.archivo.max_kb', 10240),
        ];
    }

    /** ¿El contenido corresponde a la extensión? (firma de archivo, no el nombre) */
    public static function contenidoValido(UploadedFile $archivo): bool
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $inicio = (string) @file_get_contents($archivo->getRealPath(), false, null, 0, 8);

        return match ($ext) {
            'pdf'  => str_starts_with($inicio, '%PDF-'),
            // Un .docx es un ZIP con word/document.xml adentro.
            'docx' => str_starts_with($inicio, "PK\x03\x04") && self::esDocx($archivo->getRealPath()),
            default => false,
        };
    }

    private static function esDocx(string $ruta): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($ruta) !== true) {
            return false;
        }
        $ok = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $ok;
    }

    public static function huella(UploadedFile $archivo): string
    {
        return hash_file('sha256', $archivo->getRealPath());
    }

    public static function duplicada(Convocatoria $convocatoria, string $huella): ?HojaVida
    {
        return $convocatoria->hojasVida()->where('archivo_hash', $huella)->first();
    }

    /**
     * @param array<string, mixed> $datos datos declarados (link) o [] (lote)
     */
    public function guardar(Convocatoria $convocatoria, UploadedFile $archivo, string $origen, array $datos = []): HojaVida
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $huella = self::huella($archivo);
        $ruta = $archivo->storeAs("hv/{$convocatoria->id}", Str::uuid() . ".{$ext}", 'local');

        // El nombre original se conserva (el instructivo pide un nombre de
        // archivo concreto y se evalúa), pero sin rutas ni caracteres de control.
        $nombreOriginal = Str::limit(preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', basename($archivo->getClientOriginalName())), 250, '');

        try {
            return $convocatoria->hojasVida()->create(array_merge([
                'origen'         => $origen,
                'archivo_path'   => $ruta,
                'archivo_nombre' => $nombreOriginal !== '' ? $nombreOriginal : "hoja-de-vida.{$ext}",
                'archivo_ext'    => $ext,
                'archivo_bytes'  => (int) $archivo->getSize(),
                'archivo_hash'   => $huella,
                'estado'         => 'pendiente',
            ], $datos));
        } catch (\Throwable $e) {
            // Si no quedó registrada, el archivo no debe quedar huérfano en disco.
            Storage::disk('local')->delete($ruta);
            throw $e;
        }
    }
}
