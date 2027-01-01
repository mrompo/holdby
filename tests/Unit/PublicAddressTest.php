<?php

use App\Infrastructure\Configuration\PublicAddress;

test('RNF-16: vale una dirección completa', function (string $url) {
    PublicAddress::ensureValid($url);
})->with(['https://holdby.example', 'http://localhost:8000', 'http://192.0.2.7', 'http://[2001:db8::1]:8000', 'https://HoldBy.example/ruta.'])->throwsNoExceptions();

test('RNF-16: una dirección pública sin su nombre o sin http se rechaza y se dice cuál es', function (string $wrong) {
    expect(fn () => PublicAddress::ensureValid($wrong))->toThrow(RuntimeException::class, "APP_URL no admite «{$wrong}»");
})->with(['holdby.example', 'holdby.example:8000', '//holdby.example', 'https://', 'ftp://holdby.example', 'https://año.example', 'https://holdby.example.', 'https://holdby.example.:8443', 'HTTPS://holdby.example', 'https://hold_by.example', 'https://192.168.1', 'https://300.1.1.1', 'https://holdby.1', 'https://holdby.example:0']);
