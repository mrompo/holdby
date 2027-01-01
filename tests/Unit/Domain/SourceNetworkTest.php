<?php

use App\Domain\Access\SourceNetwork;

test('RNF-05: en IPv6 cuenta la red y no la dirección', function (string $address, string $network) {
    expect(SourceNetwork::of($address))->toBe($network);
})->with([
    'la primera de una red' => ['2001:db8:1:2::1', '2001:db8:1:2::/64'],
    'otra de la misma' => ['2001:db8:1:2:ffff:ffff:ffff:ffff', '2001:db8:1:2::/64'],
    'escrita entera' => ['2001:0DB8:0001:0002:0000:0000:0000:0001', '2001:db8:1:2::/64'],
    'de la red de al lado' => ['2001:db8:1:3::1', '2001:db8:1:3::/64'],
]);

test('RNF-05: en IPv4 cuenta la dirección, también escrita como IPv6', function (string $address, string $counted) {
    expect(SourceNetwork::of($address))->toBe($counted);
})->with([['192.0.2.1', '192.0.2.1'], ['::ffff:192.0.2.1', '192.0.2.1'], ['::ffff:c000:201', '192.0.2.1']]);

test('RNF-05: sin una dirección que se entienda cuenta lo que haya', function () {
    expect(SourceNetwork::of(''))->toBe('');
});
