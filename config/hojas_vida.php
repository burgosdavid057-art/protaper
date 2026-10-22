<?php

/*
|--------------------------------------------------------------------------
| Selección de hojas de vida (módulo «hojas_vida»)
|--------------------------------------------------------------------------
| Fuente: «Instructivo hoja de vida 2026-2» y «Guía para la elaboración de
| hoja de vida — Prácticas profesionales Psicología» (Facultad de Psicología y
| Ciencias Sociales, U. Católica Luis Amigó).
|
| Cada hoja de vida se califica en dos frentes:
|  1. GUÍA: ¿la construyó como pide el instructivo? (filtro ATS de forma).
|  2. PERFIL: ¿se ajusta a lo que busca la agencia de práctica?
| El puntaje total pondera ambos (peso configurable por convocatoria).
*/

return [

    /*
    | Criterios del instructivo. `peso` = importancia relativa (se normaliza a
    | 100). `evalua`:
    |  · 'ia':         lo juzga el modelo leyendo la HV;
    |  · 'regla':      lo decide el sistema con una regla fija;
    |  · 'regla_o_ia': regla si puede decidir, y si no, el modelo. Para lo que
    |                  se MIDE (mayúsculas, extensión): en la corrida real el
    |                  modelo dijo que "MARIANA LÓPEZ VÉLEZ" no estaba en
    |                  mayúsculas y contó 3 líneas en un perfil de 7;
    |  · 'vision':     la foto, con un modelo que ve imágenes.
    | Los criterios que no se pueden verificar no restan: salen del cálculo.
    */
    'criterios_guia' => [
        'foto' => [
            'nombre' => 'Foto formal',
            'detalle' => 'Tipo documento, fondo blanco o azul, rostro despejado y de frente, sin gorra ni gafas deportivas, vestuario formal (sin logos ni camisetas de tiras), sin exceso de maquillaje o accesorios. No una foto de redes sociales.',
            'peso' => 8, 'evalua' => 'vision',
        ],
        'nombre' => [
            'nombre' => 'Nombre completo en MAYÚSCULA SOSTENIDA',
            'detalle' => 'Tal como aparece en el documento de identidad, todo en mayúsculas.',
            'peso' => 5, 'evalua' => 'regla_o_ia',
        ],
        'perfil_extension' => [
            'nombre' => 'Perfil profesional de 9 a 12 líneas',
            'detalle' => 'Entre 9 y 12 líneas, separadas en 2 o 3 párrafos.',
            'peso' => 7, 'evalua' => 'regla_o_ia',
        ],
        'perfil_tercera_persona' => [
            'nombre' => 'Perfil redactado en tercera persona',
            'detalle' => 'Nada de "soy", "tengo", "me considero": debe leerse como "Estudiante de… que ha desarrollado…".',
            'peso' => 6, 'evalua' => 'ia',
        ],
        'perfil_estructura' => [
            'nombre' => 'Perfil en el orden pedido',
            'detalle' => 'Párrafo 1: rol, carrera, semestre, institución y conocimientos adquiridos. Párrafo 2: competencias desde el HACER (habilidades y destrezas desarrolladas en experiencias). Párrafo 3: competencias desde el SER. Que sirva para cualquier ámbito de práctica.',
            'peso' => 10, 'evalua' => 'ia',
        ],
        'perfil_competencias' => [
            'nombre' => 'Competencias observables, no cualidades personales',
            'detalle' => 'Presenta competencias que puedan observarse (saber, saber hacer, saber estar). No lista cualidades personales sueltas ("responsable, puntual, alegre").',
            'peso' => 7, 'evalua' => 'ia',
        ],
        'datos_personales' => [
            'nombre' => 'Datos personales completos',
            'detalle' => 'Documento de identidad sin puntos ni comas, dirección con barrio y ciudad, teléfono(s), celular y correo electrónico institucional.',
            'peso' => 9, 'evalua' => 'ia',
        ],
        'semestre_nivel' => [
            'nombre' => 'Semestre en número arábigo y nivel en romano',
            'detalle' => 'Semestre que cursará durante la práctica en número arábigo (9) y nivel de práctica en número romano (I o II).',
            'peso' => 4, 'evalua' => 'ia',
        ],
        'contrato_aprendizaje' => [
            'nombre' => 'Responde lo del contrato de aprendizaje',
            'detalle' => 'Indica si ha firmado antes un contrato de aprendizaje y si puede acceder a él.',
            'peso' => 4, 'evalua' => 'ia',
        ],
        'formacion' => [
            'nombre' => 'Formación en orden cronológico descendente',
            'detalle' => 'De lo más reciente hacia atrás, con institución, título y fechas. La carrera en curso como "8 semestre de Psicología — julio 2022 – en curso".',
            'peso' => 8, 'evalua' => 'ia',
        ],
        'formacion_complementaria' => [
            'nombre' => 'Formación complementaria (3 a 5)',
            'detalle' => 'Entre 3 y 5 talleres, seminarios o cursos, cada uno de más de 16 horas, con entidad que certifica y fecha, en orden descendente.',
            'peso' => 9, 'evalua' => 'ia',
        ],
        'referencias' => [
            'nombre' => 'Una referencia personal y una familiar',
            'detalle' => 'Con nombre, parentesco o relación, cargo o profesión, empresa y teléfono. La familiar NO puede ser de primer grado (papá, mamá, hijos ni pareja).',
            'peso' => 8, 'evalua' => 'ia',
        ],
        'firma' => [
            'nombre' => 'Firma digital y cédula al final',
            'detalle' => 'Firma digital y número de cédula al cierre de la hoja de vida, no en una hoja aparte. La firma digital es una IMAGEN insertada: si el sistema detectó la imagen de firma y la cédula aparece al cierre, cumple.',
            'peso' => 5, 'evalua' => 'ia',
        ],
        'ortografia' => [
            'nombre' => 'Ortografía y redacción',
            'detalle' => 'Uso correcto de mayúsculas, tildes, puntuación y gramática.',
            'peso' => 7, 'evalua' => 'ia',
        ],
        'nombre_archivo' => [
            'nombre' => 'Nombre del archivo',
            'detalle' => 'HV. APELLIDOS NOMBRES (AAAA-S), p. ej. «HV. PEREZ GOMEZ MARIA JOSE (2026-2)»; para la agencia se agrega la fecha de envío.',
            'peso' => 3, 'evalua' => 'regla',
        ],
    ],

    /*
    | Ámbitos de práctica y las competencias que la guía (COLPSIC 2019) asocia a
    | cada uno. Son el perfil PROVISIONAL de una convocatoria: al crearla se
    | precargan como requisitos y la coordinación los ajusta a lo que pida la
    | agencia.
    */
    'ambitos' => [
        'organizacional' => [
            'nombre' => 'Psicología Organizacional',
            'competencias' => [
                'Empatía y habilidades comunicativas, con capacidad de influir en otros',
                'Análisis, comprensión y manejo del clima laboral',
                'Manejo y resolución de problemas',
                'Liderazgo',
                'Manejo y administración de pruebas psicológicas',
                'Procesos de selección de personal, análisis y descripción de cargos',
                'Manejo de dinámicas grupales',
            ],
        ],
        'educativo' => [
            'nombre' => 'Psicología Educativa',
            'competencias' => [
                'Conocimiento de la Ley 1090 de 2006 que regula el ejercicio profesional',
                'Detección, valoración e inclusión escolar (necesidades educativas diversas)',
                'Mejoramiento del clima escolar y la convivencia (prevención e intervención en aula)',
                'Orientación vocacional, profesional y laboral',
                'Mejoramiento del acto educativo: asesoría, tutoría y consultoría a la comunidad educativa',
            ],
        ],
        'social_comunitario' => [
            'nombre' => 'Psicología Social – Comunitaria',
            'competencias' => [
                'Análisis y explicación de fenómenos psicosociales',
                'Trabajo con grupos y comunidades en su contexto',
                'Comprensión de representaciones sociales y construcción de realidad de los grupos',
                'Reconstrucción de memoria y significados sociales',
                'Comunicación e influencia social',
            ],
        ],
        'clinico' => [
            'nombre' => 'Psicología Clínica',
            'competencias' => [
                'Espíritu investigador y actualización permanente',
                'Trabajo en equipo',
                'Actitud ética: respeto por las normas y leyes del ejercicio profesional',
                'Diseño y aplicación de procedimientos de evaluación, intervención y consultoría',
                'Capacitación y estrategias de promoción y prevención en salud',
                'Identificación de riesgos individuales y colectivos en la comunidad',
                'Diseño e implementación de protocolos de evaluación y tratamiento',
            ],
        ],
        'otro' => [
            'nombre' => 'Otro ámbito',
            'competencias' => [],
        ],
    ],

    /*
    | Puntaje total = guía × peso_guia + perfil × (100 − peso_guia). El perfil
    | pesa más por defecto: la agencia elige por ajuste; la guía muestra rigor.
    */
    'peso_guia_defecto' => 40,

    /*
    | Bandas absolutas del puntaje total. La agrupación "3 mejores / 3 más o
    | menos / 3 que nada que ver" es RELATIVA al grupo de hojas de vida; la banda
    | dice además qué tan buenas son en términos absolutos.
    */
    'bandas' => [
        'alta'  => 70,   // ≥ 70
        'media' => 45,   // 45–69  (por debajo: baja)
    ],

    // Cuántas hojas de vida van en cada grupo de la terna (lo pidió la agencia: 3).
    'por_grupo_defecto' => 3,

    /*
    | Archivos. Word mientras el docente revisa; PDF ya aprobada (instructivo,
    | pasos 9 y 10). El .doc binario antiguo no se acepta: su texto no se
    | extrae de forma confiable.
    */
    'archivo' => [
        'extensiones' => ['pdf', 'docx'],
        'max_kb'      => 10240,
    ],

    // Texto máximo de la HV que se manda al modelo (≈ 3 páginas).
    'max_caracteres' => 9000,

    // Dominio del correo institucional (datos personales).
    'dominios_institucionales' => array_values(array_filter(array_map('trim',
        explode(',', (string) env('HV_DOMINIOS_INSTITUCIONALES', 'amigo.edu.co'))))),

    /*
    | Modelos de Groq. El de texto es el de la app (services.groq.model); la
    | foto necesita uno que vea imágenes: gpt-oss no las acepta. Vacío = la
    | foto solo se revisa con reglas (presencia y fondo).
    */
    'modelo_vision' => env('HV_MODELO_VISION', 'qwen/qwen3.8-27b'),

    // Un análisis "procesando" por más de esto se da por caído y se reintenta.
    'minutos_procesando' => 10,

    // Intentos antes de marcar una hoja de vida como fallida.
    'max_intentos' => 3,
];
