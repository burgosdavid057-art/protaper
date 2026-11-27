<?php

/*
|--------------------------------------------------------------------------
| Fuentes de verificación de antecedentes
|--------------------------------------------------------------------------
| Consultas oficiales que el Club hace antes de contratar. Ninguna se
| automatiza: todas tienen CAPTCHA o piden el usuario del titular, y el
| aplicativo no los evade. Quien verifica abre la página oficial, consulta con
| el documento del candidato y registra aquí el resultado con el certificado.
|
| - quien:      'club' (lo consulta el Club con el documento del candidato) o
|               'candidato' (solo el titular puede descargarlo: se le pide).
| - excluyente: un registro en esta fuente impide contratar para cargos con
|               trato con menores (todos los del Club). Las demás fuentes
|               muestran el hallazgo para que decida la Dirección.
|
| Revisado en octubre de 2026. Si una entidad cambia su página, se ajusta aquí.
*/

return [
    /*
    | Cuánto vale una consulta antes de repetirla (Administración, 25-nov: «repetible
    | cada año con el personal actual»). Una fuente puede tener su propia
    | `vigencia_meses`. Ojo: la Ley 1918 pide repetir la de delitos sexuales cada
    | 4 meses mientras dure el contrato.
    */
    'vigencia_meses' => (int) env('ANTECEDENTES_VIGENCIA_MESES', 12),

    'fuentes' => [
        'delitos_sexuales' => [
            'nombre'      => 'Inhabilidades por delitos sexuales contra menores',
            'entidad'     => 'Policía Nacional — Ley 1918 de 2018',
            'url'         => 'https://inhabilidades.policia.gov.co:8080/',
            'que'         => 'Si la persona fue condenada por delitos sexuales contra menores de edad y está inhabilitada para trabajar con ellos.',
            'quien'       => 'club',
            'excluyente'  => true,
            'como'        => 'Solo la puede hacer una entidad autorizada por el ICBF. Pide tipo y número de documento, fecha de expedición del documento, nombre y NIT del Club. Mientras dure el contrato, la ley pide repetirla cada 4 meses.',
        ],
        'policia' => [
            'nombre'      => 'Antecedentes judiciales',
            'entidad'     => 'Policía Nacional',
            'url'         => 'https://antecedentes.policia.gov.co:7005/WebJudicial/',
            'que'         => 'Si la persona tiene asuntos pendientes con las autoridades judiciales.',
            'quien'       => 'club',
            'excluyente'  => false,
            'como'        => 'Acepta los términos, escribe el número de documento y resuelve el CAPTCHA. Guarda la respuesta en PDF (Imprimir → Guardar como PDF).',
        ],
        'procuraduria' => [
            'nombre'      => 'Antecedentes disciplinarios',
            'entidad'     => 'Procuraduría General de la Nación',
            'url'         => 'https://www.procuraduria.gov.co/Pages/certificado-antecedentes.aspx',
            'que'         => 'Sanciones disciplinarias e inhabilidades para ejercer cargos o contratar.',
            'quien'       => 'club',
            'excluyente'  => false,
            'como'        => 'Botón "Generar certificado de antecedentes": tipo y número de documento y una pregunta de seguridad. Descarga el PDF firmado.',
        ],
        'contraloria' => [
            'nombre'      => 'Antecedentes fiscales',
            'entidad'     => 'Contraloría General de la República',
            'url'         => 'https://www.contraloria.gov.co/control-fiscal/responsabilidad-fiscal/certificado-de-antecedentes-fiscales',
            'que'         => 'Si la persona aparece en el Boletín de Responsables Fiscales (detrimento de recursos públicos).',
            'quien'       => 'club',
            'excluyente'  => false,
            'como'        => 'Persona natural, tipo y número de documento y CAPTCHA. Descarga el PDF con su código de verificación.',
        ],
        'redam' => [
            'nombre'      => 'Deudores alimentarios morosos (REDAM)',
            'entidad'     => 'REDAM — Ley 2097 de 2021',
            'url'         => 'https://www.redam.gov.co/',
            'que'         => 'Si la persona está reportada por deber 3 o más cuotas de alimentos.',
            'quien'       => 'candidato',
            'excluyente'  => false,
            'como'        => 'El certificado lo descarga el titular desde Carpeta Ciudadana (gov.co) con su usuario. Pídeselo al candidato y súbelo aquí.',
        ],
    ],
];
