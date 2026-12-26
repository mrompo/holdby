<?php

use App\Infrastructure\Configuration\RequiredVariables;

return [

    // Se guardan los nombres que faltan, nunca los valores: así funciona también con la configuración en caché.
    'missing_variables' => array_values(array_filter(
        RequiredVariables::NAMES,
        fn (string $name): bool => blank(env($name)),
    )),

    // Commit publicado. Lo fija la imagen al construirse.
    'version' => env('APP_VERSION', 'desarrollo'),

    'repository_url' => 'https://github.com/mrompo/holdby',

];
