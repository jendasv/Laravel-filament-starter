# Laravel + Filament starter

Base for new Laravel projects: Docker environment, Laravel 13, PostgreSQL 17, Redis, Filament 5 admin
(the only authentication), MFA, roles & permissions, login rate limiting, security headers,
authentication & audit logs, settings, health checks, Horizon, backups and GitLab CI.

## Requirements

Docker (Engine + Compose v2) and `make`. PHP, Composer and Node are **not** needed on the host.
On Windows keep the project inside WSL2.

## First run

```bash
make init
```

This copies `.env.example` to `.env` (with your `UID`/`GID`), builds images, installs dependencies,
generates the app key and runs migrations with seeders.

| What | URL |
|---|---|
| App | http://localhost:8080 |
| Admin | http://localhost:8080/admin |
| Mailpit | http://localhost:8025 |
| Vite HMR | http://localhost:5173 |

## Commands

Run `make` to list all targets (`up`, `down`, `build`, `logs`, `sh`, `artisan`, `composer`, `npm`,
`test`, `stan`, `pint`, `fresh`).

## Starting a new project from this template

```bash
git clone <starter-repo> my-project && cd my-project
rm -rf .git && git init
# adjust APP_NAME, COMPOSE_PROJECT_NAME and ports in .env.example
make init
```

## Docker services

| Service | Purpose |
|---|---|
| `app` | PHP-FPM (`dev` target of `docker/php/Dockerfile`) |
| `web` | nginx, port 8080 |
| `db` | PostgreSQL 17 (+ `testing` database for Pest) |
| `redis` | cache, sessions, queues, rate limiter |
| `queue` | queue worker |
| `scheduler` | `schedule:work` |
| `mailpit` | catches outgoing mail |
| `node` | Vite dev server |

Xdebug: set `XDEBUG=1` in `.env`, then `make build && make up`.
The `prod` Dockerfile target builds an immutable image (no dev dependencies, built assets, OPcache).
