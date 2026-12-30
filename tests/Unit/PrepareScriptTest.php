<?php

// docker/prepare.sh se ejecuta en cada «docker compose up»: con todo instalado no puede necesitar la red.

/** @return list<string> Lo que llama el guion, con órdenes de mentira, en una carpeta de prueba. */
function preparationSteps(int $lockWritten, ?int $installed): array
{
    $directory = sys_get_temp_dir().'/holdby-preparar-'.bin2hex(random_bytes(6));
    mkdir($directory.'/bin', recursive: true);

    foreach (['composer', 'npm', 'php'] as $command) {
        file_put_contents("{$directory}/bin/{$command}", "#!/bin/sh\necho {$command} >> calls\n");
        chmod("{$directory}/bin/{$command}", 0755);
    }

    file_put_contents($directory.'/.env', "APP_KEY=una-clave\n");
    touch($directory.'/package-lock.json', $lockWritten);

    if ($installed !== null) {
        mkdir($directory.'/node_modules');
        touch($directory.'/node_modules/.package-lock.json', $installed);
    }

    $script = dirname(__DIR__, 2).'/docker/prepare.sh';
    exec(sprintf('cd %s && PATH=%1$s/bin:"$PATH" sh %s 2>&1', escapeshellarg($directory), escapeshellarg($script)), result_code: $status);

    expect($status)->toBe(0);

    return file($directory.'/calls', FILE_IGNORE_NEW_LINES);
}

test('C14: con las dependencias del navegador al día, preparar no las vuelve a instalar', function () {
    expect(preparationSteps(lockWritten: 1_000_000, installed: 2_000_000))->not->toContain('npm');
});

test('C14: preparar instala las dependencias del navegador si faltan o han cambiado', function (?int $installed) {
    expect(preparationSteps(lockWritten: 2_000_000, installed: $installed))->toContain('npm');
})->with([
    'sin instalar' => [null],
    'con otro lock desde la última vez' => [1_000_000],
]);
