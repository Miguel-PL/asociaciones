<?php

return [

    'name' => 'Miradas Violetas',

    'tagline' => 'Red vecinal por la igualdad y la visibilidad',

    'admin_email' => 'miradas@asociaciones.test',

    'description' => 'Miradas Violetas es una red vecinal que trabaja por la igualdad, '.
        'la visibilidad y la lucha contra la violencia de género.',

    /*
    | Dominios que sirven este sitio. El primero es el principal.
    | En desarrollo se usan los dominios .test de Herd.
    | PENDIENTE: miradasvioletas.es es provisional hasta confirmar el real.
    */
    'domains' => [
        'miradas-violetas.test',
        'miradasvioletas.es',
    ],

    'enabled' => config('sites.enabled.miradas-violetas', true),

    'colors' => [
        'primary' => '#7e22ce',
        'secondary' => '#db2777',
        'accent' => '#facc15',
    ],

    'logo' => 'assets/logo.svg',

    'favicon' => 'assets/favicon.svg',

    // Tarjeta de reparto en redes, 1200x630. Las redes no aceptan SVG, asi que
    // no puede ser el logo. Ver README.md para como se genera.
    'social_image' => 'assets/social.png',

    // PENDIENTE: datos de contacto de relleno hasta confirmar los reales.
    'contact' => [
        'email' => 'hola@miradasvioletas.es',
        'address' => 'Caudete',
    ],

    // PENDIENTE: enlaces a redes sociales reales.
    'social' => [
        'instagram' => 'https://instagram.com/',
        'facebook' => 'https://facebook.com/',
    ],

    'nav' => [
        'quienes-somos',
        'como-participar',
    ],

    'footer' => [
        'legal' => 'aviso-legal',
        'privacy' => 'privacidad',
    ],

];
