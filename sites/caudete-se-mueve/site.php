<?php

return [

    'name' => 'Caudete Se Mueve',

    'tagline' => 'La asociación vecinal de Caudete',

    'admin_email' => 'webcaudetesemueve@gmail.com',

    'description' => 'Caudete Se Mueve es la asociación vecinal de Caudete. '.
        'Trabajamos por el mundo con actividades, propuestas y participación.',

    /*
    | Dominios que sirven este sitio. El primero es el principal.
    | En desarrollo se usan los dominios .test de Herd.
    */
    'domains' => [
        'caudetesemueve.es',
        'www.caudetesemueve.es',
    ],

    'enabled' => config('sites.enabled.caudete-se-mueve', true),

    'colors' => [
        'primary' => '#176b2c',
        'primary-dark' => '#104d22',
        'secondary' => '#58a63c',
        'accent' => '#a8cf62',
    ],

    'logo' => 'assets/logo.svg',

    'favicon' => 'assets/favicon.svg',

    // Tarjeta de reparto en redes, 1200x630. Las redes no aceptan SVG, asi que
    // no puede ser el logo. Ver README.md para como se genera.
    'social_image' => 'assets/social.png',

    'contact' => [
        'email' => 'hola@caudetesemueve.es',
        'phone' => '+34 644 15 48 52',
        'address' => 'C. Isaac Peral, 10, 02660 Caudete, Albacete, España',
    ],

    // PENDIENTE: enlaces a redes sociales reales.
    'social' => [
        'facebook' => 'https://www.facebook.com/caudetemueve/',
        'instagram' => 'https://www.instagram.com/caudetesemueve/',
        'x' => 'https://x.com/', // La asociación no tiene cuenta de Twitter, pero se deja el enlace por si acaso más adelante se crean una cuenta.
    ],

    /*
    | Páginas que aparecen en el menú de la cabecera. Son slugs de páginas ya
    | publicadas: el enlace solo se muestra si la página existe.
    */
    'nav' => [
        'quienes-somos',
        'que-hacemos',
        'colabora',
    ],

    'footer' => [
        'board' => 'junta-directiva',
        'legal' => 'aviso-legal',
        'privacy' => 'privacidad',
    ],

];
