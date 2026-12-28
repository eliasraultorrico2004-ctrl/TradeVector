<?php

use App\Http\Middleware\NormalizeAuthEmail;
use Laravel\Fortify\Features;

/** Rutas estándar de Fortify, formularios Blade y segundo factor con confirmación obligatoria. */
return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/cuenta',
    'prefix' => '',
    'domain' => null,
    'middleware' => ['web', NormalizeAuthEmail::class],
    'auth_middleware' => 'auth',
    'views' => true,
    'limiters' => ['login' => 'login', 'two-factor' => 'two-factor', 'verification' => '6,1', 'confirm-password' => '6,1'],
    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
    ],
];
