<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds security headers to every web response (config/security.php → headers).
 *
 * The CSP nonce is shared with Vite, Livewire and Filament (they all read
 * Vite::cspNonce()), so their inline <script> tags are allowed automatically.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.headers.enabled')) {
            return $next($request);
        }

        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', (string) config('security.headers.frame_options'));
        $headers->set('Referrer-Policy', (string) config('security.headers.referrer_policy'));
        $headers->set('Permissions-Policy', (string) config('security.headers.permissions_policy'));
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if (config('security.headers.csp.enabled')) {
            $this->addContentSecurityPolicy($response, $nonce);
        }

        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', $this->hsts());
        }

        return $response;
    }

    private function addContentSecurityPolicy(Response $response, string $nonce): void
    {
        $reportUri = (string) config('security.headers.csp.report_uri');
        $header = config('security.headers.csp.report_only')
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        $response->headers->set($header, $this->buildPolicy($nonce, $reportUri));
        $response->headers->set('Reporting-Endpoints', 'csp-endpoint="'.url($reportUri).'"');
    }

    private function buildPolicy(string $nonce, string $reportUri): string
    {
        /** @var array<string, list<string>> $directives */
        $directives = config('security.headers.csp.directives', []);

        if (app()->isLocal()) {
            /** @var array<string, list<string>> $devSources */
            $devSources = config('security.headers.csp.dev_sources', []);

            foreach ($devSources as $directive => $sources) {
                $directives[$directive] = [...($directives[$directive] ?? []), ...$sources];
            }
        }

        $parts = [];

        foreach ($directives as $directive => $sources) {
            $sources = array_map(
                static fn (string $source): string => $source === "'nonce'" ? "'nonce-{$nonce}'" : $source,
                $sources,
            );

            $parts[] = trim($directive.' '.implode(' ', $sources));
        }

        $parts[] = 'report-uri '.$reportUri;
        $parts[] = 'report-to csp-endpoint';

        return implode('; ', $parts);
    }

    private function hsts(): string
    {
        $value = 'max-age='.(int) config('security.headers.hsts.max_age');

        if (config('security.headers.hsts.include_subdomains')) {
            $value .= '; includeSubDomains';
        }

        if (config('security.headers.hsts.preload')) {
            $value .= '; preload';
        }

        return $value;
    }
}
