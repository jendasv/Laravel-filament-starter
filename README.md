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
| `queue` | Horizon (queue workers) |
| `scheduler` | `schedule:work` |
| `mailpit` | catches outgoing mail |
| `node` | Vite dev server |

Xdebug: set `XDEBUG=1` in `.env`, then `make build && make up`.
The `prod` Dockerfile target builds an immutable image (no dev dependencies, built assets, OPcache).

## Admin & authentication

- The admin panel at `/admin` is the only authentication in the app. There is no registration.
- `make init` / `make fresh` seed a **super admin** from `SUPER_ADMIN_*` in `.env`.
  Locally the defaults are `admin@example.com` / `password`. Outside `local`, both values are required.
- More admins: `make artisan cmd="app:create-admin"` (interactive), or in the admin under Access → Users.
- **MFA** (authenticator app + recovery codes) is required by default (`ADMIN_MFA_REQUIRED`).
  On first sign-in the user is asked to set it up. Admins can reset a user's MFA from the users table.
- **Login protection:** Filament allows 5 attempts per minute per IP. On top of that, an account is locked
  after `LOGIN_LOCKOUT_ATTEMPTS` failures within `LOGIN_LOCKOUT_SECONDS`, whatever IP they come from.
  The lockout is logged and the account owner gets a single e-mail.

## Roles & permissions

Permissions are defined in `config/access.php` as `resource => [abilities]` and are named
`{resource}.{ability}` (e.g. `user.update`). The `super_admin` role can do everything except deleting
itself, changing the super admin role, or writing to logs.

Adding a new Filament resource:

1. Add the resource with its abilities to `config/access.php`, then run `make artisan cmd="permissions:sync"`
   (the seeder runs it too).
2. Create a policy that extends `App\Policies\ResourcePolicy` (or `ReadOnlyResourcePolicy`) and
   returns the resource key from `resource()`.
3. Assign the permissions to roles in the admin (Access → Roles).

The panel uses `strictAuthorization()`, so a resource without a policy fails loudly.

## Security & logs

| Feature | Where |
|---|---|
| Security headers, CSP (Report-Only by default), HSTS in production | `app/Http/Middleware/SecurityHeaders.php`, `config/security.php` |
| CSP violation reports | `POST /csp-report` → `storage/logs/security-*.log` |
| Sign-in log (login, logout, failed, lockout, password reset) | Admin → Logs → Sign-ins, `config/security.php` (`AUTH_LOG_IP_MODE`: `full` / `anonymized` / `none`) |
| Audit log (users, roles, role/permission assignments, password & MFA changes) | Admin → Logs → Audit log (`spatie/laravel-activitylog`) |

Both logs are pruned daily (`AUTH_LOG_RETENTION_DAYS`, `ACTIVITY_LOG_RETENTION_DAYS`).
Once `security.log` stays free of CSP reports during normal use, switch to enforcing with `CSP_REPORT_ONLY=false`.

## Settings, health, queues, backups

| Feature | Where |
|---|---|
| Settings (`spatie/laravel-settings`), example `App\Settings\GeneralSettings` | Admin → System → Settings, migrations in `database/settings/` |
| Health checks (`spatie/laravel-health`), run every minute | Admin → System → Health, `/up` for load balancers |
| Queues (Laravel Horizon) | `/horizon` (permission `system.view_horizon`, also locally) |
| Backups (`spatie/laravel-backup`): PostgreSQL dump + `storage/app` | Admin → System → Backups, `config/backup.php`, disk `backups` (`BACKUP_DISKS`) |

Scheduled tasks are in `routes/console.php` (run by the `scheduler` container).

## CI (GitLab)

`.gitlab-ci.yml` runs Pint, PHPStan (code quality report), Pest on PostgreSQL 17 + Redis, and the Vite build.
PHP jobs use the `dev` image from `docker/php/Dockerfile`, pushed to the project's container registry.
It is rebuilt when `docker/php/` changes. To build it by hand, run a pipeline with `BUILD_CI_IMAGE=1`.
