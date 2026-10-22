<?php

namespace App\Services\HojasVida;

/**
 * El archivo no tiene texto que leer (p. ej. un PDF escaneado como imagen).
 * Reintentar no sirve: hay que pedir otro archivo.
 */
class HojaVidaIlegibleException extends \RuntimeException {}
