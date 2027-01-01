<?php

// Ayudas para las normas que se comprueban leyendo el texto de los archivos.

/**
 * Sin comentarios, para que mencionar algo no cuente como usarlo. Las líneas no se mueven.
 *
 * @return array<string, string> Contenido por ruta relativa.
 */
function projectFiles(string $pattern): array
{
    $root = dirname(__DIR__).'/';
    $files = [];
    [$directory, $suffix] = explode('*', $pattern, 2);

    if (! is_dir($root.$directory)) {
        return [];
    }

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (str_ends_with($file->getPathname(), $suffix)) {
            $path = substr($file->getPathname(), strlen($root));
            $files[$path] = withoutComments($path, (string) file_get_contents($file->getPathname()));
        }
    }

    return $files;
}

function withoutComments(string $path, string $content): string
{
    $blank = fn (string $comment): string => str_repeat("\n", substr_count($comment, "\n"));

    if (str_ends_with($path, '.blade.php')) {
        return (string) preg_replace_callback('/\{\{--.*?--\}\}/s', fn (array $match): string => $blank($match[0]), $content);
    }

    if (str_ends_with($path, '.css')) {
        // Las cadenas se reconocen antes: un «/*» dentro de una no abre un comentario.
        return (string) preg_replace_callback(
            '#("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\')|/\*.*?\*/#s',
            fn (array $match): string => ($match[1] ?? '') !== '' ? $match[0] : $blank($match[0]),
            $content,
        );
    }

    if (! str_ends_with($path, '.php')) {
        return $content;
    }

    return implode('', array_map(
        fn (PhpToken $token): string => $token->is([T_COMMENT, T_DOC_COMMENT]) ? $blank($token->text) : $token->text,
        PhpToken::tokenize($content),
    ));
}

/**
 * @param  array<string, string>  $files
 * @return list<string> «archivo:línea» de cada coincidencia.
 */
function linesMatching(string $regex, array $files): array
{
    $found = [];

    foreach ($files as $path => $content) {
        // Sin esto, una expresión que no termina de leer un archivo lo daría por bueno.
        if (preg_match_all($regex, $content, $matches, PREG_OFFSET_CAPTURE) === false) {
            throw new RuntimeException($path.': '.preg_last_error_msg());
        }

        foreach ($matches[0] as [$text, $offset]) {
            $start = $offset + strlen($text) - strlen(ltrim($text));
            $found[] = $path.':'.(substr_count($content, "\n", 0, $start) + 1);
        }
    }

    return $found;
}

/** @return list<string> Los iconos que define el sistema de diseño. */
function designSystemIcons(?string $css = null): array
{
    $css ??= (string) file_get_contents(dirname(__DIR__).'/public/css/holdby.css');
    preg_match_all('/^\.hb-icon--([a-z][a-z0-9-]*)/m', $css, $icons);

    return $icons[1];
}

/** @return list<string> Los iconos que piden los componentes de una vista. */
function usedIcons(string $view): array
{
    preg_match_all('/<x-hb\.(?:icon[^>]*\sname|[^>]*\sicon)=(["\'])(.+?)\1/', $view, $used);

    return $used[2];
}
