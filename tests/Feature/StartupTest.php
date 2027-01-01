<?php

use App\Infrastructure\Configuration\RequiredVariables;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

test('RNF-06: la app no arranca si falta una variable', function (string $variable) {
    $result = Process::path(base_path())->env([$variable => ''])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())->toContain($variable);
})->with(RequiredVariables::NAMES);

test('RNF-06: todas las variables obligatorias están en .env.example', function (string $variable) {
    expect(file_get_contents(base_path('.env.example')))->toMatch("/^{$variable}=/m");
})->with(RequiredVariables::NAMES);

test('RNF-16: con un proxy mal escrito la app no arranca y dice cuál es', function (string $wrong) {
    $result = Process::path(base_path())->env(['TRUSTED_PROXIES' => "10.0.0.0/8, {$wrong}"])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())->toContain("TRUSTED_PROXIES no admite «{$wrong}»");
})->with(['*', '0', '0.0.0.0/0']);

// Arrancando de verdad: Laravel lee la dirección antes que nadie, y con algunas de estas fallaría él sin decir cuál es.
test('RNF-16: con una dirección pública mal escrita la app no arranca y dice cuál es', function (string $url) {
    $result = Process::path(base_path())->env(['APP_URL' => $url, 'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'LOG_CHANNEL' => 'stderr'])
        ->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->errorOutput())->toContain("APP_URL no admite «{$url}»");
})->with([
    'sin https' => 'holdby.example',
    'solo el principio' => 'https://',
    'espacio delante' => ' https://holdby.example',
    'espacio detrás' => 'https://holdby.example ',
    'con eñe' => 'https://año.example',
    'comodín' => 'https://*',
    'dos direcciones' => 'https://holdby.example,https://otro.example',
    'puerto imposible' => 'https://holdby.example:99999',
    'puerto con letras' => 'https://holdby.example:puerto',
    'punto final' => 'https://holdby.example.',
    'IP incompleta' => 'https://192.168.1',
]);

test('RNF-06: una dirección pública con solo un espacio es como si faltara', function () {
    $result = Process::path(base_path())->env(['APP_URL' => ' ', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'LOG_CHANNEL' => 'stderr'])
        ->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()->and($result->errorOutput())->toContain('Faltan variables de entorno: APP_URL');
});

// Antes de leer la configuración, la app aún no sabe dónde escribir el registro.
test('RNF-10: si falla un archivo de configuración, se dice cuál y por qué, sin datos', function (string $file) {
    $folder = sys_get_temp_dir().'/configuracion-'.uniqid();
    File::copyDirectory(config_path(), $folder);
    File::put("{$folder}/{$file}", '<?php throw new RuntimeException("Falta algo de lia@norte.example");');
    $start = 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->useConfigPath($argv[1]);'
        .'exit($app->handleCommand(new Symfony\Component\Console\Input\ArgvInput(["artisan", "about"])));';

    $result = Process::path(base_path())->env(['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'LOG_CHANNEL' => 'stderr'])
        ->run(['php', '-r', $start, $folder]);
    File::deleteDirectory($folder);

    expect($result->exitCode())->toBe(1)
        ->and($result->errorOutput())->toMatch('/^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] RuntimeException: Falta algo de \[oculto\]/m')->toContain("{$file}:1")
        ->and($result->output().$result->errorOutput())->toContain('El motivo está en el registro.')
        ->not->toContain('lia@norte.example')->not->toContain('facade');
})->with(['antes que las demás' => 'aaa.php', 'después de las demás' => 'zzz.php']);
