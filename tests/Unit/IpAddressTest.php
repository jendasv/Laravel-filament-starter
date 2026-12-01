<?php

declare(strict_types=1);

use App\Support\IpAddress;

it('anonymizes IP addresses', function (?string $ip, ?string $expected): void {
    expect(IpAddress::anonymize($ip))->toBe($expected);
})->with([
    'ipv4' => ['192.168.1.77', '192.168.1.0'],
    'ipv6' => ['2001:db8:abcd:12:1:2:3:4', '2001:db8:abcd::'],
    'invalid' => ['not-an-ip', null],
    'null' => [null, null],
]);

it('respects the storage mode', function (): void {
    expect(IpAddress::forStorage('10.0.0.5', 'full'))->toBe('10.0.0.5')
        ->and(IpAddress::forStorage('10.0.0.5', 'anonymized'))->toBe('10.0.0.0')
        ->and(IpAddress::forStorage('10.0.0.5', 'none'))->toBeNull();
});
