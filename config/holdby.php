<?php

use App\Infrastructure\Configuration\RequiredVariables;

return [

    // Se guardan los nombres que faltan, nunca los valores: así funciona también con la configuración en caché.
    'missing_variables' => array_values(array_filter(
        RequiredVariables::NAMES,
        fn (string $name): bool => blank(env($name)),
    )),

    // Métodos de entrada activados, separados por comas (RF-35).
    'login_methods' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('LOGIN_METHODS', 'password')),
    ))),

    // Commit publicado. Lo fija la imagen al construirse.
    'version' => env('APP_VERSION', 'desarrollo'),

    // La de todas las organizaciones: el MVP no necesita más, así que no se pregunta ni se guarda.
    'timezone' => 'Europe/Madrid',

    // Archivo con datos que no van al repositorio. Solo lo lee la carga de ejemplos, en local y en pruebas.
    'private_data_file' => env('PRIVATE_DATA_FILE'),

    'repository_url' => 'https://github.com/mrompo/holdby',

];
