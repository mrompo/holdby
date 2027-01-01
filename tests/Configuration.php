<?php

// Ayuda para probar lo que cambia según las variables de entorno.

/** La configuración tal como quedaría con esas variables de entorno; con «null», sin definir. */
function configurationWith(string $file, array $variables): array
{
    $before = [];

    foreach ($variables as $name => $value) {
        $before[$name] = [$_ENV[$name] ?? null, $_SERVER[$name] ?? null, getenv($name)];
        unset($_ENV[$name], $_SERVER[$name]);
        putenv($name);

        if ($value !== null) {
            $_SERVER[$name] = $value;
        }
    }

    try {
        return require config_path($file.'.php');
    } finally {
        foreach ($before as $name => [$env, $server, $process]) {
            unset($_ENV[$name], $_SERVER[$name]);
            $env === null ?: $_ENV[$name] = $env;
            $server === null ?: $_SERVER[$name] = $server;
            $process === false ?: putenv("{$name}={$process}");
        }
    }
}
