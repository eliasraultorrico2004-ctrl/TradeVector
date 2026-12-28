<?php

/** Traducciones de las reglas utilizadas por los formularios de esta fase. */
return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'email' => 'Introduce un correo electrónico válido en :attribute.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'unique' => 'El valor de :attribute ya está registrado.',
    'enum' => 'El valor seleccionado en :attribute no es válido.',
    'min' => ['string' => 'El campo :attribute debe tener al menos :min caracteres.'],
    'max' => ['string' => 'El campo :attribute no puede superar :max caracteres.'],
    'password' => [
        'letters' => 'La contraseña debe incluir letras.',
        'mixed' => 'La contraseña debe incluir mayúsculas y minúsculas.',
        'numbers' => 'La contraseña debe incluir números.',
        'symbols' => 'La contraseña debe incluir símbolos.',
        'uncompromised' => 'Elige una contraseña distinta.',
    ],
    'attributes' => [
        'name' => 'nombre', 'email' => 'correo electrónico', 'password' => 'contraseña',
        'public_name' => 'nombre visible', 'publicName' => 'nombre visible',
        'seller_type' => 'tipo de vendedor', 'sellerType' => 'tipo de vendedor', 'bio' => 'presentación',
    ],
];
