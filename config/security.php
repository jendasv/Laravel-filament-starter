<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Super admin
    |--------------------------------------------------------------------------
    | Seeded by SuperAdminSeeder. The role bypasses all Gate / Policy checks.
    | In production the password must be set explicitly, there is no default.
    */

    'super_admin' => [
        'role' => 'super_admin',
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin authentication
    |--------------------------------------------------------------------------
    | Filament itself limits login submissions to 5 per minute per IP and the
    | MFA challenge per user. On top of that we lock an account (by e-mail)
    | after repeated failures, regardless of the IP the attempts come from.
    */

    'auth' => [
        'mfa_required' => (bool) env('ADMIN_MFA_REQUIRED', true),

        'account_lockout' => [
            'max_attempts' => (int) env('LOGIN_LOCKOUT_ATTEMPTS', 10),
            'decay_seconds' => (int) env('LOGIN_LOCKOUT_SECONDS', 900),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication log
    |--------------------------------------------------------------------------
    | ip_mode: "full" stores the IP, "anonymized" zeroes the last octet (IPv4)
    | or the last 80 bits (IPv6), "none" stores nothing (GDPR friendly).
    */

    'authentication_log' => [
        'enabled' => (bool) env('AUTH_LOG_ENABLED', true),
        'ip_mode' => env('AUTH_LOG_IP_MODE', 'anonymized'),
        'retention_days' => (int) env('AUTH_LOG_RETENTION_DAYS', 90),
    ],

    'activity_log' => [
        'retention_days' => (int) env('ACTIVITY_LOG_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security headers
    |--------------------------------------------------------------------------
    */

    'headers' => [
        'enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),

        'csp' => [
            'enabled' => (bool) env('CSP_ENABLED', true),
            // Start in report-only mode, switch to enforcing once no violations are reported.
            'report_only' => (bool) env('CSP_REPORT_ONLY', true),
            'report_uri' => '/csp-report',
            'directives' => [
                'default-src' => ["'self'"],
                'base-uri' => ["'self'"],
                'form-action' => ["'self'"],
                'frame-ancestors' => ["'none'"],
                'object-src' => ["'none'"],
                // Livewire / Alpine evaluate expressions at runtime, Filament uses inline styles.
                'script-src' => ["'self'", "'unsafe-eval'", "'nonce'"],
                'style-src' => ["'self'", "'unsafe-inline'"],
                'img-src' => ["'self'", 'data:', 'blob:'],
                'font-src' => ["'self'", 'data:'],
                'connect-src' => ["'self'"],
            ],
            // Extra sources used only while developing (Vite dev server, HMR websocket).
            'dev_sources' => [
                'script-src' => ['http://localhost:5173'],
                'style-src' => ['http://localhost:5173'],
                'connect-src' => ['http://localhost:5173', 'ws://localhost:5173'],
                'font-src' => ['http://localhost:5173'],
                'img-src' => ['http://localhost:5173'],
            ],
        ],

        'referrer_policy' => 'strict-origin-when-cross-origin',
        'permissions_policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
        'frame_options' => 'DENY',

        'hsts' => [
            // Sent only in production and only over HTTPS.
            'max_age' => (int) env('HSTS_MAX_AGE', 31536000),
            'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),
            'preload' => (bool) env('HSTS_PRELOAD', false),
        ],
    ],

];
