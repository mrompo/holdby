<?php

declare(strict_types=1);

// Falla si una carpeta baja de su mínimo (RNF-09). Una carpeta que aún no existe se avisa y no cuenta.
const MINIMUMS = [
    'app/Domain' => 100.0,
    'app/Application' => 95.0,
    'app/Http' => 80.0,
    'app/Livewire' => 80.0,
];

$report = simplexml_load_file($argv[1] ?? 'storage/coverage.xml');

if ($report === false) {
    fwrite(STDERR, "No se puede leer el informe de cobertura.\n");
    exit(1);
}

$root = dirname(__DIR__).'/';
$failed = false;

foreach (MINIMUMS as $directory => $minimum) {
    $statements = 0;
    $covered = 0;

    foreach ($report->xpath('//file') ?: [] as $file) {
        if (str_starts_with((string) $file['name'], $root.$directory.'/')) {
            $statements += (int) $file->metrics['statements'];
            $covered += (int) $file->metrics['coveredstatements'];
        }
    }

    if ($statements === 0) {
        // Con código pero sin medir, el mínimo no se estaría comprobando.
        $hasCode = is_dir($root.$directory);
        echo $directory.': '.($hasCode ? "existe, pero el informe no la mide\n" : "todavía no existe\n");
        $failed = $failed || $hasCode;

        continue;
    }

    $percentage = 100 * $covered / $statements;
    $passes = $percentage >= $minimum;
    $failed = $failed || ! $passes;
    printf("%s: %.1f %% (mínimo %d %%) %s\n", $directory, $percentage, $minimum, $passes ? 'bien' : 'INSUFICIENTE');
}

exit($failed ? 1 : 0);
