<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Receives CSP violation reports (both the legacy "csp-report" format
 * and the Reporting API format) and writes them to the "security" log channel.
 */
class CspReportController
{
    private const int MAX_REPORTS = 20;

    public function __invoke(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);

        if (is_array($payload)) {
            // Reporting API sends a list of reports, the legacy format a single object.
            $reports = array_is_list($payload) ? $payload : [$payload];

            foreach (array_slice($reports, 0, self::MAX_REPORTS) as $report) {
                if (! is_array($report)) {
                    continue;
                }

                $body = $report['csp-report'] ?? $report['body'] ?? $report;

                Log::channel('security')->warning('CSP violation', is_array($body) ? $this->sanitize($body) : []);
            }
        }

        return response()->noContent();
    }

    /**
     * @param  array<mixed>  $body
     * @return array<string, string>
     */
    private function sanitize(array $body): array
    {
        $keys = [
            'document-uri', 'documentURL', 'violated-directive', 'effectiveDirective', 'effective-directive',
            'blocked-uri', 'blockedURL', 'source-file', 'sourceFile', 'line-number', 'lineNumber', 'disposition',
        ];

        $clean = [];

        foreach ($keys as $key) {
            if (isset($body[$key]) && is_scalar($body[$key])) {
                $clean[$key] = mb_substr((string) $body[$key], 0, 500);
            }
        }

        return $clean;
    }
}
