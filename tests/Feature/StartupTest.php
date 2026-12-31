<?php

use App\Infrastructure\Configuration\RequiredVariables;
use Illuminate\Support\Facades\Process;

test('RNF-06: la app no arranca si falta una variable', function (string $variable) {
    $result = Process::path(base_path())->env([$variable => ''])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())->toContain($variable);
})->with(RequiredVariables::NAMES);

test('RNF-06: todas las variables obligatorias están en .env.example', function (string $variable) {
    expect(file_get_contents(base_path('.env.example')))->toMatch("/^{$variable}=/m");
})->with(RequiredVariables::NAMES);

test('RNF-16: con un proxy mal escrito la app no arranca y dice cuál es', function () {
    $result = Process::path(base_path())->env(['TRUSTED_PROXIES' => '10.0.0.0/8, *'])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())->toContain('TRUSTED_PROXIES no admite «*»');
});

test('RNF-16: con una dirección pública mal escrita la app no arranca y dice cuál es', function () {
    $result = Process::path(base_path())->env(['APP_URL' => 'holdby.example'])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())->toContain('APP_URL no admite «holdby.example»');
});
