<?php

$production = env('APP_ENV', 'production') === 'production';

return [

    'account' => [
        'name' => env('ADMIN_NAME', 'Administracion'),
        'password' => env('ADMIN_PASSWORD', $production ? null : 'asociaciones'),
    ],

    'superadmin' => [
        'email' => env('SUPERADMIN_EMAIL', $production ? null : 'admin@asociaciones.test'),
        'name' => env('SUPERADMIN_NAME'),
        'password' => env('SUPERADMIN_PASSWORD', $production ? null : 'asociaciones'),
    ],

];
