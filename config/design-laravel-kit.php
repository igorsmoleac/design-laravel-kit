<?php

return [
    'id_prefix' => 'dlk',
    'assets_path' => 'vendor/design-laravel-kit',
    'strict_urls' => env('DESIGN_LARAVEL_KIT_STRICT_URLS', env('APP_ENV', 'production') === 'local'),
    'spid' => [
        // ATTENZIONE: il pacchetto NON registra le route `/spid/login/*`. Questi URL sono segnaposto:
        // l'applicazione host deve implementare le route o sovrascrivere l'elenco (in questo config
        // o tramite il prop `providers` di `<x-italia::spid-button>`), altrimenti i link restituiranno 404.
        'providers' => [
            ['name' => 'Poste Italiane', 'url' => '/spid/login/poste'],
            ['name' => 'Aruba PEC', 'url' => '/spid/login/aruba'],
            ['name' => 'InfoCert', 'url' => '/spid/login/infocert'],
            ['name' => 'Sielte', 'url' => '/spid/login/sielte'],
            ['name' => 'Namirial', 'url' => '/spid/login/namirial'],
            ['name' => 'Intesi Group', 'url' => '/spid/login/intesi-group'],
            ['name' => 'Etna Hitech', 'url' => '/spid/login/etna-hitech'],
            ['name' => 'InfoCamere', 'url' => '/spid/login/infocamere'],
            ['name' => 'Lepida', 'url' => '/spid/login/lepida'],
            ['name' => 'Register', 'url' => '/spid/login/register'],
            ['name' => 'TeamSystem', 'url' => '/spid/login/teamsystem'],
            ['name' => 'TI Trust Technologies', 'url' => '/spid/login/ti-trust'],
        ],
    ],
];
