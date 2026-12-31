<?php

use App\Infrastructure\Configuration\TrustedProxiesList;

test('RNF-16: valen direcciones y rangos', function (array $proxies) {
    TrustedProxiesList::ensureValid($proxies);
})->with([
    'ninguno' => [[]],
    'direcciones' => [['192.0.2.7', '2001:db8::1']],
    'rangos' => [['10.0.0.0/8', '192.0.2.7/32', '2001:db8::/32', '2001:db8::1/128']],
])->throwsNoExceptions();

test('RNF-16: lo que no es una dirección ni un rango se rechaza y se dice cuál es', function (string $wrong) {
    expect(fn () => TrustedProxiesList::ensureValid(['10.0.0.0/8', $wrong]))
        ->toThrow(RuntimeException::class, "TRUSTED_PROXIES no admite «{$wrong}»");
})->with([
    '*', '**', 'REMOTE_ADDR', 'private_ranges', 'proxy.example', '10.0.0', '10.0.0.0/33', '10.0.0.0/', '10.0.0.0/-1', '10.0.0.0/8/8',
    '0', '0.0.0.0/0', '::/0', '10.0.0.0/00', '10.0.0.0/08',
    '10.0.0.0/255.0.0.0', '2001:db8::/129', '10.0.0.0 192.0.2.7',
]);
