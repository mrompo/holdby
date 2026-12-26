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
