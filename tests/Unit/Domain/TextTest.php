<?php

// Cómo se guardan los textos que escribe una persona (RNF-04).

use App\Domain\Writing\Text;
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
    'sin espacio' => ['José Mar', 'JoséMar', false],
    'la tilde aparte' => ['Sí', "SI\u{0301}", true],
    'con tilde y sin ella' => ['Sí', 'Si', false],
    ['Todas', 'Todos', false],
    'no es UTF-8' => ["\xFF", 'a', false],
]);
