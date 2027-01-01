<?php

// Cómo se guardan los textos que escribe una persona (RNF-04).

use App\Domain\Writing\Text;
use App\Domain\Writing\TextProblem;
use Illuminate\Support\Str;

test('RNF-04: un texto se guarda sin lo que no se ve en sus extremos', function (string $written, string $kept) {
    expect(Text::clean($written))->toBe($kept);
})->with([
    ["\u{200B} Avisos\u{FEFF}\n", 'Avisos'],
    ["A\u{200B}visos", "A\u{200B}visos"],
    'un corazón con su color' => ["Gracias \u{2764}\u{FE0F}", "Gracias \u{2764}\u{FE0F}"],
    'una tilde escrita aparte' => ["Si\u{0301}", "S\u{00ED}"],
    'una bandera regional' => ["\u{1F3F4}\u{E0067}\u{E0062}\u{E007F} ", "\u{1F3F4}\u{E0067}\u{E0062}\u{E007F}"],
]);

// Unicode los cuenta entre los que no se ven, pero se pintan aunque estén solos.
test('RNF-04: un signo que se ve se guarda también en un extremo', function (string $sign) {
    expect(Text::clean(" {$sign} Avisos\u{200B}"))->toBe("{$sign} Avisos")
        ->and(Text::clean("Avisos {$sign}\u{FEFF} "))->toBe("Avisos {$sign}")
        ->and(Text::problem($sign, 100))->toBeNull();
})->with([
    'U+0600' => "\u{0600}", 'U+0605' => "\u{0605}", 'U+06DD' => "\u{06DD}", 'U+070F' => "\u{070F}", 'U+0890' => "\u{0890}", 'U+0891' => "\u{0891}",
    'U+08E2' => "\u{08E2}", 'U+110BD' => "\u{110BD}", 'U+110CD' => "\u{110CD}", 'U+13430' => "\u{13430}", 'U+1343F' => "\u{1343F}", 'U+FFF9' => "\u{FFF9}", 'U+FFFB' => "\u{FFFB}",
]);

test('RNF-04: un texto solo con cosas que no se ven falta', function (string $written) {
    expect(Text::problem($written, 100))->toBe(TextProblem::Missing);
})->with(["\u{200B}", "\u{FE0F}", "\u{2800}\u{3164}", "\u{1D159}\u{00AD}"]);

test('RNF-04: lo guardado no cambia al volver de un formulario, que Laravel recorta', function () {
    // Cada carácter que quita Laravel, a los dos lados. Con uno que se quedara, corregir daría siempre un 409.
    preg_match_all('/\\\\x\{([0-9A-F]+)\}/', Str::INVISIBLE_CHARACTERS, $found);
    expect($found[1])->not->toBeEmpty();

    foreach ($found[1] as $code) {
        $unseen = mb_chr((int) hexdec($code));
        expect(Text::clean("{$unseen}Avisos{$unseen}"))->toBe('Avisos', "U+{$code}");
    }
});

test('RNF-04: de un enlace solo se quita lo que sobra en los extremos', function () {
    // Cambiar cómo está escrita una letra podría llevar a otro sitio.
    expect(Text::trim(" https://a.example/Si\u{0301}\u{200B} "))->toBe("https://a.example/Si\u{0301}");
});

test('RF-05: dos textos que se leen igual cuentan como el mismo', function (string $one, string $other, bool $same) {
    expect(Text::readAs($one) === Text::readAs($other))->toBe($same);
})->with([
    ['Todas', " tO\u{200B}das\u{00A0}", true],
    ['Solo dos', "solo \n dos", true],
    ['a b', "a \u{200B} b", true],
    ['a b', "a\u{2800}b", true],
    'los rellenos que no se pintan' => ['José', "Jo\u{3164}\u{115F}sé", true],
    'un relleno que deja hueco' => ['José Mar', "José\u{1160}Mar", true],
    'otro relleno que deja hueco' => ['José Mar', "José\u{FFA0}Mar", true],
    'un relleno que deja hueco no se quita' => ['José', "Jo\u{1160}sé", false],
    'un relleno no separa dos palabras' => ['José Mar', "José\u{3164}Mar", false],
    'un relleno en un extremo' => ['a', "a \u{3164}", true],
    'un espacio antes de algo que no se ve' => ['a', "a \u{FE0F}", true],
    'una nota sin cabeza, que no se ve' => ['Pago', "Pa\u{1D159}go", true],
    'un guion que no se ve' => ['José', "Jo\u{AD}sé", true],
    'algo que no se ve entre la letra y su tilde' => ['Sí', "Si\u{200B}\u{0301}", true],
    // Lo guardado de cada feature se comparó así: distinguirlos pediría recalcularlo.
    'un signo que se ve, en un extremo' => ['Plan', "\u{0601} Plan", true],
    'un signo que se ve, en medio' => ['Plan', "Pl\u{06DD}an", true],
    'sin espacio' => ['José Mar', 'JoséMar', false],
    'la tilde aparte' => ['Sí', "SI\u{0301}", true],
    'con tilde y sin ella' => ['Sí', 'Si', false],
    ['Todas', 'Todos', false],
    'no es UTF-8' => ["\xFF", 'a', false],
]);
