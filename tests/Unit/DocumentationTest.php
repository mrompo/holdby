<?php

// La documentación que se puede comparar con el código no puede quedarse atrás.

use App\Infrastructure\Configuration\RequiredVariables;

function projectFile(string $path): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/'.$path);
}

function firstMatch(string $regex, string $path): string
{
    expect(preg_match($regex, projectFile($path), $match))->toBe(1, "{$path} no contiene {$regex}");

    return $match[1];
}

/** @return array<string, string> Contenido de cada ADR por nombre de archivo. */
function decisions(): array
{
    $files = [];

    foreach (projectFiles('docs/adr/*.md') as $path => $content) {
        if (basename($path) !== 'README.md') {
            $files[basename($path)] = $content;
        }
    }

    ksort($files);

    return $files;
}

test('RNF-06: el README y .env.example recogen las variables obligatorias', function () {
    $section = firstMatch('/^## Variables\n(.*?)^## /ms', 'README.md');
    preg_match_all('/^\|([^|]+)\|/m', $section, $cells);
    preg_match_all('/`([A-Z_]+)`/', implode('', $cells[1]), $documented);

    $example = firstMatch('/^# Obligatorias\n(.*?)^# Opcionales/ms', '.env.example');
    preg_match_all('/^([A-Z_]+)=/m', $example, $copied);

    expect($documented[1])->toEqualCanonicalizing(RequiredVariables::NAMES)
        ->and($copied[1])->toEqualCanonicalizing(RequiredVariables::NAMES);
});

test('C14: el README dice las versiones que se usan', function () {
    $stack = firstMatch('/^## Stack y arquitectura\n(.*?)^## /ms', 'README.md');

    expect($stack)
        ->toContain('PHP '.firstMatch('/^FROM \S+-php([\d.]+) AS base/m', 'Dockerfile').',')
        ->toContain('PostgreSQL '.firstMatch('/image: postgres:(\d+)/', 'compose.yaml').',')
        ->toContain('Laravel '.firstMatch('#"laravel/framework": "\^(\d+)#', 'composer.json').',')
        ->toContain('Pest '.firstMatch('#"pestphp/pest": "\^(\d+)#', 'composer.json').'.');
});

test('C14: cada decisión de arquitectura tiene su estado, sus partes y cuándo revisarla', function () {
    expect(decisions())->not->toBeEmpty();

    foreach (decisions() as $file => $content) {
        $number = substr($file, 0, 4);

        expect($content)->toMatch("/\\A# {$number}\\. \\S/", $file)
            ->toMatch('/^\*\*Estado:\*\* (propuesta|aceptada|descartada|sustituida por \[\d{4}\]\(\d{4}-[a-z0-9-]+\.md\))$/m', $file);

        foreach (['Contexto', 'Decisión', 'Alternativas descartadas', 'Consecuencias', 'Cuándo revisarla'] as $part) {
            expect($content)->toMatch("/^## {$part}\\n\\n\\S/m", "{$file}: {$part}");
        }
    }
});

test('C14: una decisión sustituida y la que la sustituye se enlazan', function () {
    $decisions = decisions();
    $broken = [];

    foreach ($decisions as $file => $content) {
        if (preg_match('/^\*\*Estado:\*\* sustituida por \[\d{4}\]\((.+?)\)$/m', $content, $match) === 1
            && ! str_contains($decisions[$match[1]] ?? '', "]({$file})")) {
            $broken[] = "{$file} → {$match[1]}";
        }
    }

    expect($broken)->toBe([]);
});

test('C14: el índice de decisiones coincide con cada una', function () {
    $expected = [];

    foreach (decisions() as $file => $content) {
        preg_match('/\A# (\d{4})\. (.+)$/m', $content, $title);
        preg_match('/^\*\*Estado:\*\* (.+)$/m', $content, $state);
        $expected[] = "| [{$title[1]}]({$file}) | {$title[2]} | {$state[1]} |";
    }

    preg_match_all('/^\| \[\d{4}\].*$/m', projectFile('docs/adr/README.md'), $rows);

    expect($rows[0])->toBe($expected);
});

test('C14: la guía del entorno pide lo mismo que comprueba el guion', function () {
    $script = projectFile('scripts/check-environment.sh');
    preg_match_all('/^\| \[(?:.+?)\]\(.+?\)(.*)$/m', projectFile('docs/entorno.md'), $rows);
    $table = implode("\n", $rows[0]);

    preg_match('/^for tool in (.+); do$/m', $script, $tools);

    expect($table)->toContain('| '.firstMatch('/^git_min=(\S+)$/m', 'scripts/check-environment.sh').' o posterior |')
        ->toContain('`docker compose` '.firstMatch('/^compose_min=(\S+)$/m', 'scripts/check-environment.sh').' o posterior')
        ->toContain('`docker buildx`');

    preg_match_all('/\]\([^)]+\) \(`([a-z]+)`\)/', $table, $documented);

    expect($documented[1])->toBe(explode(' ', $tools[1] ?? ''));
});
