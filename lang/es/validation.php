<?php

/*
| Solo las reglas que usa ProTaper. Una regla sin traducir se ve como
| "validation.xxx" en pantalla: si agregas una regla nueva, agrégala aquí.
*/
return [
    'accepted'  => 'Debes aceptar :attribute.',
    'array'     => ':attribute no es válido.',
    'boolean'   => ':attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'date'      => ':attribute no es una fecha válida.',
    'email'     => ':attribute debe ser un correo válido.',
    'exists'    => ':attribute no es válido.',
    'file'      => ':attribute debe ser un archivo.',
    'in'        => ':attribute no es válido.',
    'integer'   => ':attribute debe ser un número entero.',
    'lowercase' => ':attribute debe ir en minúsculas.',
    'max'       => [
        'numeric' => ':attribute no puede ser mayor que :max.',
        'file'    => ':attribute no puede pesar más de :max KB.',
        'string'  => ':attribute no puede tener más de :max caracteres.',
        'array'   => ':attribute no puede tener más de :max elementos.',
    ],
    'mimes'     => ':attribute debe ser un archivo de tipo: :values.',
    'min'       => [
        'numeric' => ':attribute debe ser al menos :min.',
        'file'    => ':attribute debe pesar al menos :min KB.',
        'string'  => ':attribute debe tener al menos :min caracteres.',
        'array'   => ':attribute debe tener al menos :min elementos.',
    ],
    'numeric'   => ':attribute debe ser un número.',
    'required'  => 'Falta :attribute.',
    'required_if' => 'Falta :attribute.',
    'string'    => ':attribute debe ser texto.',
    'unique'    => 'Ya existe un registro con ese :attribute.',
    'url'       => ':attribute debe ser un enlace válido.',
    'password'  => [
        'letters' => ':attribute debe tener al menos una letra.',
        'mixed'   => ':attribute debe tener mayúsculas y minúsculas.',
        'numbers' => ':attribute debe tener al menos un número.',
        'symbols' => ':attribute debe tener al menos un símbolo.',
        'uncompromised' => 'Esa :attribute apareció en una filtración. Usa otra.',
    ],

    'attributes' => [
        'email'    => 'el correo',
        'password' => 'la contraseña',
        'name'     => 'el nombre',
        'nombre'   => 'el nombre',
        'cargo'    => 'el cargo',
        'area'     => 'el área',
        'max_uses' => 'el cupo',
    ],
];
