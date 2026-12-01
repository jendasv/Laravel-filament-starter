# CLAUDE.md — Laravel + Filament starter

Reusable base for Laravel projects: Docker environment, Filament admin with MFA, roles & permissions,
login rate limiting, security headers, authentication & audit logs, settings, health checks, queues and backups.
New projects are created by copying this repository (template) and continuing with their own history.

## How to work

- Communicate with Jan in **Czech**. Code, comments, names, commits and PRs in **English**.
- Before bigger changes (new package, structure change, migration) write a short plan and wait for approval.
- Small, focused commits in Conventional Commits style (`feat:`, `fix:`, `refactor:`, `chore:`, `docs:`).
  Never commit `.env`, keys or passwords.
- Do not add a dependency that a few lines of code can replace.

## Stack

| Layer | Choice |
|---|---|
| PHP | 8.5 (FPM, Alpine) |
| Framework | Laravel 13 |
| Admin | Filament 5 (Livewire 4) at `/admin` — the **only** authentication in the app |
| DB | PostgreSQL 17 (tests run against a separate `testing` database) |
| Cache / queues / session / rate limiter | Redis (Horizon for queues) |
| Tests | Pest |
| Static analysis / style | Larastan level 8, Laravel Pint |
| Local environment | Docker Compose (`docker/`, `compose.yaml`, `Makefile`) |

## Commands

Everything runs in Docker; the host needs only Docker and `make`.

```bash
make init          # first run: .env, build, composer install, key, migrate + seed
make up / down / build / logs
make sh            # shell in the PHP container
make artisan cmd="migrate"
make composer cmd="require vendor/package"
make npm cmd="run build"
make test          # Pest
make stan          # PHPStan level 8
make pint          # Pint (fix)
make fresh         # migrate:fresh --seed
```

URLs: app `http://localhost:8080`, admin `http://localhost:8080/admin`, Mailpit `http://localhost:8025`,
Vite HMR `http://localhost:5173`.

## PHP conventions

- `declare(strict_types=1);` in every PHP file. Types everywhere (params, returns, properties).
- Thin controllers. Logic in `app/Actions` (single public `handle()` method) or `app/Services`.
  Input via Form Requests / Livewire validation, `readonly` DTOs between layers.
- Enums for states and fixed lists.
- Eloquent: `$fillable` (never `$guarded = []`), casts via `casts()` method, eager loading (no N+1),
  `Model::shouldBeStrict()` outside production (see `AppServiceProvider`).
- Authorization through Policies + `spatie/laravel-permission`; the `super_admin` role bypasses Gate checks.
- Emails and slow work always via queue (`ShouldQueue`).

## Security

- No public registration. Admin users are created by `SuperAdminSeeder` (from `.env`) or `app:create-admin`.
- MFA enabled in Filament. Login, MFA and password reset are rate limited.
- Security headers middleware (CSP in Report-Only first), HSTS only in production.
- Authentication events are logged (IP handling configurable for GDPR); model changes in the activity log.
- Secrets only in `.env`. Keep `.env.example` up to date.

## Quality

- Before finishing a task: `make pint`, `make stan` (0 errors), `make test` (green).
- Every feature gets a Pest test (access control, rate limits, logs, headers, …).
