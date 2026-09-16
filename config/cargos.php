<?php

/*
|--------------------------------------------------------------------------
| Catálogo de cargos por área
|--------------------------------------------------------------------------
| Fuente única para los desplegables de "Cargo" y "Área" al crear/editar un
| proceso. Edita libremente esta lista; los cambios se aplican al desplegar
| (config:cache). Las claves son las áreas; cada una lista sus cargos.
|
| Nota: la IA evalúa por ÁREA (ver PerfilCargoService). Mantén las 4 familias
| con perfil definido (Logística, Administrativo, Financiero, Comercial); el
| resto usa el perfil "General".
*/

return [
    'por_area' => [
        'Logística' => [
            'Auxiliar de bodega',
            'Auxiliar de logística',
            'Coordinador de logística',
            'Conductor / repartidor',
            'Jefe de almacén',
        ],
        'Administrativo' => [
            'Auxiliar administrativo',
            'Asistente administrativo',
            'Recepcionista',
            'Coordinador administrativo',
        ],
        'Financiero' => [
            'Auxiliar contable',
            'Analista financiero',
            'Auxiliar de tesorería',
            'Coordinador financiero',
        ],
        'Comercial' => [
            'Asesor comercial',
            'Vendedor de mostrador',
            'Ejecutivo de ventas',
            'Representante de ventas',
            'Coordinador comercial',
        ],
        'Producción' => [
            'Operario de producción',
            'Auxiliar de producción',
            'Operario de máquina',
            'Supervisor de producción',
        ],
        'Gestión Humana' => [
            'Auxiliar de gestión humana',
            'Analista de selección',
            'Coordinador de gestión humana',
        ],
        'Mantenimiento' => [
            'Técnico de mantenimiento',
            'Auxiliar de mantenimiento',
            'Electromecánico',
        ],
        'Calidad' => [
            'Inspector de calidad',
            'Analista de calidad',
            'Auxiliar de calidad',
        ],
    ],
];
