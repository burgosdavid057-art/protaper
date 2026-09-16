<?php

/*
|--------------------------------------------------------------------------
| Grupos (equipos) del Club Promesas
|--------------------------------------------------------------------------
| La fuente es la API del club (`cp-grupos`, pública y de solo lectura), que
| se consulta en vivo y se guarda en caché. `respaldo` es una copia del
| 2026-09-16 para cuando la API no responda. NO se guardan correos ni datos de
| deportistas, y tampoco nombres: el respaldo solo dice qué grupos comparten
| entrenador (coach_id). Los nombres se leen en vivo de la API.
|
| Para refrescar la copia: `php artisan equipos:respaldo`.
*/

return [
    'api_url'      => env('CLUB_GRUPOS_URL', 'https://clubapi.srv1491684.hstgr.cloud/cp-grupos'),
    'cache_min'    => (int) env('CLUB_GRUPOS_CACHE_MIN', 360),

    /*
    | Un entrenador con más grupos que esto está sobrecargado: sus grupos suben
    | en "necesidad" de un entrenador nuevo.
    */
    'carga_maxima' => 3,

    'sedes' => [
        'Belén'       => 'Unidad Deportiva Andrés Escobar (Cra. 69 #30A-130)',
        'María Luisa' => 'Unidad Deportiva María Luisa Calle (Cra. 70 #1-180)',
    ],

    'respaldo' => [
        ['codigo' => 'MF2', 'nombre' => 'Minibaloncesto Mixto Grupo II (2014-2015)', 'programa' => 'Mini', 'genero' => 'Mixto', 'anio_min' => 2014, 'anio_max' => 2015, 'edad_min' => 11, 'edad_max' => 12, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 6,
            'sesiones' => [['dia_semana' => 1, 'hora_inicio' => '16:00', 'hora_fin' => '17:30', 'sede' => 'Belén', 'cancha' => 'C3'], ['dia_semana' => 3, 'hora_inicio' => '16:00', 'hora_fin' => '17:30', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'MM1', 'nombre' => 'Minibaloncesto Masculino Grupo I (2014-2015)', 'programa' => 'Mini', 'genero' => 'Masculino', 'anio_min' => 2014, 'anio_max' => 2015, 'edad_min' => 11, 'edad_max' => 12, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 18,
            'sesiones' => [['dia_semana' => 1, 'hora_inicio' => '19:00', 'hora_fin' => '20:30', 'sede' => 'Belén', 'cancha' => 'C3'], ['dia_semana' => 3, 'hora_inicio' => '19:00', 'hora_fin' => '20:30', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'U10A', 'nombre' => 'Minibaloncesto Mixto Grupo I (2016-2018)', 'programa' => 'Mini', 'genero' => 'Mixto', 'anio_min' => 2016, 'anio_max' => 2018, 'edad_min' => 8, 'edad_max' => 10, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 20,
            'sesiones' => [['dia_semana' => 1, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'C3'], ['dia_semana' => 3, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'U10B', 'nombre' => 'Minibaloncesto Mixto Grupo II (2016-2018)', 'programa' => 'Mini', 'genero' => 'Mixto', 'anio_min' => 2016, 'anio_max' => 2018, 'edad_min' => 8, 'edad_max' => 10, 'sede' => 'Belén', 'cancha' => 'Miniludoteca', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 20, 'matriculados' => 11,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '19:00', 'hora_fin' => '20:30', 'sede' => 'Belén', 'cancha' => 'Miniludoteca'], ['dia_semana' => 4, 'hora_inicio' => '19:00', 'hora_fin' => '20:30', 'sede' => 'Belén', 'cancha' => 'Miniludoteca']]],
        ['codigo' => 'U10S', 'nombre' => 'Minibaloncesto Mixto Grupo III (2016-2018)', 'programa' => 'Mini', 'genero' => 'Mixto', 'anio_min' => 2016, 'anio_max' => 2018, 'edad_min' => 8, 'edad_max' => 10, 'sede' => 'Belén', 'cancha' => 'Miniludoteca', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 20, 'matriculados' => 11,
            'sesiones' => [['dia_semana' => 6, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'sede' => 'Belén', 'cancha' => 'Miniludoteca']]],
        ['codigo' => 'U12S', 'nombre' => 'Minibaloncesto Mixto Grupo III (2013-2015)', 'programa' => 'Mini', 'genero' => 'Mixto', 'anio_min' => 2013, 'anio_max' => 2015, 'edad_min' => 11, 'edad_max' => 13, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 13,
            'sesiones' => [['dia_semana' => 6, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'FM2', 'nombre' => 'Formación Masculino Grupo II (2012-2013)', 'programa' => 'Formación', 'genero' => 'Masculino', 'anio_min' => 2012, 'anio_max' => 2013, 'edad_min' => 13, 'edad_max' => 14, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 15,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '16:00', 'hora_fin' => '17:30', 'sede' => 'Belén', 'cancha' => 'C3'], ['dia_semana' => 4, 'hora_inicio' => '16:00', 'hora_fin' => '17:30', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'F2011', 'nombre' => 'Formación Masculino Grupo I (2011)', 'programa' => 'Formación', 'genero' => 'Masculino', 'anio_min' => 2011, 'anio_max' => 2011, 'edad_min' => 15, 'edad_max' => 15, 'sede' => 'Belén', 'cancha' => 'C3', 'coach_id' => 2, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 19,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'C3'], ['dia_semana' => 4, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'C3']]],
        ['codigo' => 'F0810', 'nombre' => 'Formación Masculino Grupo I (2008-2009)', 'programa' => 'Formación', 'genero' => 'Masculino', 'anio_min' => 2008, 'anio_max' => 2009, 'edad_min' => 17, 'edad_max' => 18, 'sede' => 'María Luisa', 'cancha' => 'C1', 'coach_id' => 5, 'coach_sec_id' => 2, 'capacidad_max' => 25, 'matriculados' => 0,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '19:00', 'hora_fin' => '21:00', 'sede' => 'Maria Luisa', 'cancha' => 'C1'], ['dia_semana' => 4, 'hora_inicio' => '19:00', 'hora_fin' => '21:00', 'sede' => 'Maria Luisa', 'cancha' => 'C1']]],
        ['codigo' => 'C2011', 'nombre' => 'Competencia Masculino Grupo I (2010-2011)', 'programa' => 'Competencia', 'genero' => 'Masculino', 'anio_min' => 2010, 'anio_max' => 2011, 'edad_min' => 15, 'edad_max' => 16, 'sede' => 'María Luisa', 'cancha' => 'C1', 'coach_id' => 5, 'coach_sec_id' => 10, 'capacidad_max' => 30, 'matriculados' => 29,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '17:30', 'hora_fin' => '19:30', 'sede' => 'María Luisa', 'cancha' => 'C1'], ['dia_semana' => 3, 'hora_inicio' => '17:30', 'hora_fin' => '19:30', 'sede' => 'María Luisa', 'cancha' => 'C1'], ['dia_semana' => 4, 'hora_inicio' => '17:30', 'hora_fin' => '19:30', 'sede' => 'María Luisa', 'cancha' => 'C1']]],
        ['codigo' => 'C0810', 'nombre' => 'Competencia Masculino Grupo I (2008-2009)', 'programa' => 'Competencia', 'genero' => 'Masculino', 'anio_min' => 2008, 'anio_max' => 2009, 'edad_min' => 17, 'edad_max' => 18, 'sede' => 'María Luisa', 'cancha' => 'C1', 'coach_id' => 5, 'coach_sec_id' => 10, 'capacidad_max' => 30, 'matriculados' => 28,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '19:00', 'hora_fin' => '21:00', 'sede' => 'María Luisa', 'cancha' => 'C1'], ['dia_semana' => 3, 'hora_inicio' => '19:00', 'hora_fin' => '21:00', 'sede' => 'María Luisa', 'cancha' => 'Ludoteca'], ['dia_semana' => 4, 'hora_inicio' => '19:00', 'hora_fin' => '21:00', 'sede' => 'María Luisa', 'cancha' => 'C1']]],
        ['codigo' => 'FM10', 'nombre' => 'Formación Masculino Grupo I (2010)', 'programa' => 'Formación', 'genero' => 'Masculino', 'anio_min' => 2010, 'anio_max' => 2010, 'edad_min' => 16, 'edad_max' => 16, 'sede' => 'María Luisa', 'cancha' => 'C1', 'coach_id' => 5, 'coach_sec_id' => 2, 'capacidad_max' => 20, 'matriculados' => 0,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '17:30', 'hora_fin' => '19:30', 'sede' => 'María Luisa', 'cancha' => 'C1'], ['dia_semana' => 4, 'hora_inicio' => '17:30', 'hora_fin' => '19:30', 'sede' => 'María Luisa', 'cancha' => 'C1']]],
        ['codigo' => 'FM1', 'nombre' => 'Formación Masculino Grupo I (2012-2013)', 'programa' => 'Formación', 'genero' => 'Masculino', 'anio_min' => 2012, 'anio_max' => 2013, 'edad_min' => 13, 'edad_max' => 14, 'sede' => 'María Luisa', 'cancha' => 'C2', 'coach_id' => 7, 'coach_sec_id' => null, 'capacidad_max' => 25, 'matriculados' => 19,
            'sesiones' => [['dia_semana' => 2, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'María Luisa', 'cancha' => 'C2'], ['dia_semana' => 4, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'María Luisa', 'cancha' => 'C2']]],
        ['codigo' => 'FF1', 'nombre' => 'Formación Femenino Grupo I (2008-2013)', 'programa' => 'Formación', 'genero' => 'Femenino', 'anio_min' => 2008, 'anio_max' => 2013, 'edad_min' => 13, 'edad_max' => 18, 'sede' => 'Belén', 'cancha' => 'Ludoteca', 'coach_id' => 7, 'coach_sec_id' => 5, 'capacidad_max' => 25, 'matriculados' => 16,
            'sesiones' => [['dia_semana' => 1, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'Ludoteca'], ['dia_semana' => 3, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'Ludoteca'], ['dia_semana' => 4, 'hora_inicio' => '17:30', 'hora_fin' => '19:00', 'sede' => 'Belén', 'cancha' => 'Ludoteca']]],
    ],
];
