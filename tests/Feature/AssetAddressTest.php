<?php

// La dirección de los estilos, los guiones y los iconos: cambia cuando el navegador tiene que volver a pedirlos.

/** @return array<string, string> Dirección de cada estilo, guion e icono de la portada, por su ruta. */
function assetAddresses(string $html): array
{
    preg_match_all('/(?:href|src)="([^"]+\.(?:css|js|ico|svg|png)(?:\?[^"]*)?)"/', $html, $found);

    $addresses = [];

    foreach ($found[1] as $address) {
        $addresses[(string) parse_url($address, PHP_URL_PATH)] = (string) parse_url($address, PHP_URL_QUERY);
    }

    return $addresses;
}

test('C10: en desarrollo, la dirección de un estilo cambia cuando cambia el fichero', function () {
    $public = sys_get_temp_dir().'/holdby-public-'.bin2hex(random_bytes(6));
    mkdir($public.'/css', recursive: true);
    mkdir($public.'/js');

    foreach (['css/tokens.css', 'css/holdby.css', 'css/pages.css', 'css/portada.css', 'js/portada.js', 'favicon.ico', 'favicon.svg', 'apple-touch-icon.png'] as $file) {
        file_put_contents("{$public}/{$file}", 'antes');
    }

    app()->usePublicPath($public);
    config(['holdby.version' => 'desarrollo']);

    $before = assetAddresses((string) $this->get('/')->getContent());
    file_put_contents("{$public}/css/holdby.css", 'después');
    $after = assetAddresses((string) $this->get('/')->getContent());

    expect($before)->toHaveKey('/css/holdby.css')
        ->and($after['/css/holdby.css'])->not->toBe($before['/css/holdby.css'])
        // Los demás conservan la suya: el navegador no los vuelve a pedir.
        ->and(array_diff_assoc($after, $before))->toHaveCount(1);
});

test('C10: publicada, la dirección lleva solo la versión', function (string $version) {
    config(['holdby.version' => $version]);

    $addresses = assetAddresses((string) $this->get('/')->getContent());

    expect($addresses)->not->toBeEmpty()
        ->and(array_unique(array_values($addresses)))->toBe(["v={$version}"]);
})->with(['abc123', 'desconocida']);
