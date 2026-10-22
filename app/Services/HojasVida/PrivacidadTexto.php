<?php

namespace App\Services\HojasVida;

/**
 * Enmascara datos de contacto antes de mandar una hoja de vida a la IA
 * (minimización de datos, Ley 1581): el modelo no necesita la cédula ni los
 * teléfonos de la estudiante y sus referencias para evaluar la hoja de vida,
 * solo saber QUE están y CÓMO están escritos.
 *
 *   juana.perez@amigo.edu.co  →  [correo @amigo.edu.co]
 *   1.036.555.444             →  [número de 10 dígitos, escrito con puntos]
 *   300 123 4567              →  [número de 10 dígitos]
 *
 * Las fechas (2022-07-15, 15/07/2022) y los rangos de años (2018-2022) no se
 * tocan: la formación se evalúa por sus fechas.
 */
class PrivacidadTexto
{
    public static function enmascarar(string $texto): string
    {
        // 1. Correos: se conserva solo el dominio (¿es institucional?).
        $texto = preg_replace_callback(
            '/[A-Z0-9._%+\-]+@([A-Z0-9.\-]+\.[A-Z]{2,})/i',
            fn ($m) => '[correo @' . mb_strtolower($m[1]) . ']',
            $texto
        );

        // 2. Se apartan fechas y rangos de años para que el paso 3 no los vea.
        $apartados = [];
        $texto = preg_replace_callback(
            '/\b(?:\d{4}[\/.\-]\d{1,2}[\/.\-]\d{1,2}|\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{4}|(?:19|20)\d{2}\s*[\-–]\s*(?:19|20)\d{2})\b/u',
            function ($m) use (&$apartados) {
                $apartados[] = $m[0];
                return "\u{E000}" . (count($apartados) - 1) . "\u{E001}";
            },
            $texto
        );

        // 3. Documento y teléfonos, en sus formas conocidas (no "cualquier
        //    número con espacios": "120 2022" en una tabla de cursos no es un dato
        //    personal).
        $texto = preg_replace_callback(
            '/(?<![\d\x{E000}])(?:
                  (?:\+\s?57[\s\-]?)?\(?\d{3}\)?[\s\-]\d{3}[\s\-]?\d{4}   # celular o fijo con separadores
                | \d{1,3}(?:[.,]\d{3}){2,3}                              # documento con puntos de miles
                | (?:\+\s?57)?\d{7,13}                                   # corrido
            )(?![\d\x{E001}])/xu',
            function ($m) {
                $digitos = strlen(preg_replace('/\D/', '', preg_replace('/^\+\s?57/', '', $m[0])));
                $conPuntos = (bool) preg_match('/\d[.,]\d/', $m[0]);
                return '[número de ' . $digitos . ' dígitos' . ($conPuntos ? ', escrito con puntos' : '') . ']';
            },
            $texto
        );

        // 4. Se devuelven las fechas.
        return preg_replace_callback(
            "/\u{E000}(\d+)\u{E001}/u",
            fn ($m) => $apartados[(int) $m[1]] ?? '',
            $texto
        );
    }
}
