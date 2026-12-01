<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;

it('sends security headers', function (string $uri): void {
    $response = $this->get($uri);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy')
        ->assertHeader('Content-Security-Policy-Report-Only')
        ->assertHeaderMissing('Strict-Transport-Security');
})->with(['/', '/admin/login']);

it('puts the per-request nonce into the policy and the inline scripts', function (): void {
    $response = $this->get('/admin/login');

    $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toMatch("/script-src [^;]*'nonce-([A-Za-z0-9]+)'/");

    preg_match("/'nonce-([A-Za-z0-9]+)'/", $policy, $matches);

    // Every inline script on the page must carry the nonce.
    preg_match_all('/<script(?![^>]*\bsrc=)([^>]*)>/', (string) $response->getContent(), $inline);

    expect($inline[1])->not->toBeEmpty()
        ->each->toContain('nonce="'.$matches[1].'"');
});

it('enforces the policy when report-only is disabled', function (): void {
    config()->set('security.headers.csp.report_only', false);

    $this->get('/')
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('sends HSTS only in production over HTTPS', function (): void {
    $this->app['env'] = 'production';

    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    $this->get('http://localhost/')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('accepts CSP reports without a CSRF token and logs them', function (): void {
    Log::shouldReceive('channel')->with('security')->andReturnSelf();
    Log::shouldReceive('warning')->once()->with('CSP violation', Mockery::on(
        fn (array $context): bool => $context['violated-directive'] === 'script-src' && ! isset($context['original-policy']),
    ));

    $this->call('POST', '/csp-report', server: ['CONTENT_TYPE' => 'application/csp-report'], content: (string) json_encode([
        'csp-report' => [
            'document-uri' => 'http://localhost/admin',
            'violated-directive' => 'script-src',
            'blocked-uri' => 'inline',
            'original-policy' => str_repeat('x', 5000),
        ],
    ]))->assertNoContent();
});
