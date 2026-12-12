# Greenland

Greenland is a Laravel-based digital commerce platform with a public service
catalog, customer accounts, a seller workspace, and staff administration. It
brings together marketplace listings and orders with domain-specific workflows
for digital services, gift cards, gifts, websites, domains, proxies, phone
numbers, top-ups, bill payments, and peer-to-peer listings.

What a customer can actually buy depends on the configured country coverage,
seller eligibility, provider integrations, feature settings, and enabled
payment methods. A catalog entry does not by itself mean a provider or
transaction flow is live.

## Contents

- [Technology](#technology)
- [Requirements](#requirements)
- [First-time setup on Windows and XAMPP](#first-time-setup-on-windows-and-xampp)
- [Create the first administrator](#create-the-first-administrator)
- [Run the application](#run-the-application)
- [Environment and integrations](#environment-and-integrations)
- [Tests and code quality](#tests-and-code-quality)
- [Useful commands](#useful-commands)
- [Project structure](#project-structure)
- [Production checklist](#production-checklist)

## Technology

- PHP 8.3+
- Laravel 13
- Livewire 4 and Flux UI
- Filament 5 for staff administration
- Tailwind CSS 4 and Vite Plus for frontend assets
- SQLite by default; MySQL/MariaDB and other Laravel-supported database
  connections can be configured
- Composer for PHP dependencies and npm for frontend dependencies

## Requirements

Install the following before setting up the project:

1. PHP 8.3 or later with the extensions required by Laravel and the Composer
   dependencies. Check the exact requirements with `composer check-platform-reqs`.
2. Composer 2.
3. Node.js and npm versions supported by the installed Vite Plus toolchain.
4. Git, if you are cloning the repository.
5. A database. SQLite is the default and needs no separate database server;
   alternatively, use MySQL/MariaDB or another configured Laravel database.

On Windows, make sure the PHP used by PowerShell is the intended PHP 8.3+
installation. With XAMPP, you can add its `php` directory to `PATH` or invoke
that installation's `php.exe` and Composer accordingly. The built-in Laravel
development server does not require Apache; start XAMPP's MySQL service only
if you choose MySQL/MariaDB.

## First-time setup on Windows and XAMPP

Open PowerShell and go to the project directory:

```powershell
cd C:\xampps\htdocs\market-greenland
```

Check that the required tools are available:

```powershell
php -v
composer --version
node --version
npm --version
```

Create a local environment file if one does not already exist. This does not
overwrite an existing `.env`:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

The example configuration uses SQLite. Ensure the SQLite database file exists
before the first migration:

```powershell
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
```

Open `.env` and set at least:

- `APP_NAME` and `APP_URL` for your local environment.
- `DB_CONNECTION=sqlite` to use the default SQLite setup, or the database
  connection details if you are using MySQL/MariaDB.
- `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` before creating the first
  administrator (see [Create the first administrator](#create-the-first-administrator)).

For MySQL/MariaDB, start the database service, create an empty database and
database user, then set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` before running the
setup.

Run the repository's setup script:

```powershell
composer run setup
```

This script installs Composer dependencies, creates `.env` if missing,
generates the application key, runs migrations, installs npm dependencies, and
builds frontend assets. It does **not** seed the database; create the
administrator and seed initial catalog/settings data as described below.
Review the command output and resolve any reported PHP extension or database
errors before continuing.

If you prefer to run setup steps individually, use:

```powershell
composer install
php artisan key:generate
php artisan migrate
npm install
npm run build
```

The `.env` file must exist and the database must be configured before running
these commands. Create the first admin credentials before seeding.

## Create the first administrator

The database seeder creates initial settings, catalogs, permissions, and the
first super administrator. The admin seeder requires bootstrap credentials in
`.env`:

```dotenv
ADMIN_NAME="Greenland Administrator"
ADMIN_EMAIL=admin@example.test
ADMIN_PASSWORD="Use-a-unique-password-with-letters-42!"
```

Use your own email and a unique password with at least 12 characters, mixed
case, numbers, and symbols. Do not commit these values or share a real
administrator password. Then run:

```powershell
php artisan db:seed
```

After the first administrator has been created, remove `ADMIN_PASSWORD` from
`.env`. Keep `ADMIN_EMAIL` set if you run the full seeder again: the seeder uses
it to find the existing administrator and will not reset that account's
password. The first admin must change the bootstrap password after signing in.

The staff panel is available at `/admin`. Customer registration and sign-in
routes are provided by the application; the authenticated customer workspace
is available at `/dashboard`.

## Run the application

For predictable local development, open separate PowerShell terminals in the
project directory.

**Terminal 1 — Laravel web server:**

```powershell
php artisan serve
```

Open the URL printed by Artisan (normally `http://127.0.0.1:8000`). The
application health endpoint is `/up`.

**Terminal 2 — frontend development server:**

```powershell
npm run dev
```

Keep this running while developing frontend assets. For a built-asset run
instead, stop the Vite process and run `npm run build`.

**Terminal 3 — background queue worker:**

```powershell
php artisan queue:work
```

The default queue connection is `database`. The worker is needed for queued
jobs and asynchronous provider workflows; leave this terminal running during
local development.

**Terminal 4 — scheduled tasks:**

```powershell
php artisan schedule:work
```

The scheduler runs tasks registered in `routes/console.php`, including cleanup,
order expiry, provider synchronization, and reconciliation. Some tasks require
their associated providers and credentials to be configured.

The Composer `dev` script is also configured in `composer.json` as
`composer run dev`. The separate commands above are useful when you want to
see and control each local process independently.

## Environment and integrations

`.env.example` is the canonical inventory of environment variables. It
contains the standard Laravel settings and configuration groups for services
such as mail, storage, registrars, payment gateways, bill payments, proxies,
and seller plans. Copy it to `.env` for local work; never put real credentials
in source control.

Most external services require provider accounts, credentials, mappings,
country/product coverage, webhook configuration, and operational approval
before they can be used. In particular:

- Payment gateways are seeded inactive. Configure and verify the provider
  account and webhook before enabling a gateway.
- Bill-payment checkout and the optional residential proxy integration are
  disabled by default.
- Provider-backed orders, deposits, withdrawals, and peer-to-peer money flows
  must not be treated as production-ready just because their application
  screens or configuration exist.
- Configure mail delivery before relying on email verification, password
  resets, or other outbound email.

Keep production secrets out of the repository, use HTTPS, and set
`APP_DEBUG=false` outside local development. Do not enable a real-money
integration until its credentials, webhooks, operational controls, and
required approvals have been verified.

## Tests and code quality

Run the complete project test script:

```powershell
composer run test
```

This runs the configured style check, PHPStan analysis, and Laravel test suite.
To run only the application tests:

```powershell
php artisan test --compact
```

Other individual checks are available:

```powershell
composer run lint
composer run lint:check
composer run types:check
```

## Useful commands

Run these from the project root:

```powershell
php artisan route:list
php artisan migrate:status
php artisan db:seed
php artisan queue:failed
php artisan optimize:clear
```

`php artisan db:seed` runs all seeders, including the admin bootstrap seeder;
ensure `ADMIN_EMAIL` is configured as described above.

## Project structure

| Path | Purpose |
| --- | --- |
| `app/` | Application models, services, policies, jobs, events, Livewire components, and Filament administration |
| `routes/` | Public, authenticated, business, API, settings, and scheduled-task definitions |
| `resources/` | Blade views, JavaScript, and CSS |
| `database/migrations/` | Database schema |
| `database/seeders/` | Initial settings, permissions, catalogs, and admin bootstrap |
| `config/` | Laravel and feature/provider configuration |
| `tests/` | Pest unit and feature tests |
| `docs/` | Project architecture and product reference material |

## Production checklist

Before deploying, at minimum:

- Use production-grade secrets and keep `.env` outside version control.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and the correct `APP_URL`.
- Configure and verify the production database, cache, queue, filesystem, and
  mail services.
- Build frontend assets with `npm run build`.
- Run migrations as a deliberate deployment step after taking appropriate
  backups; do not rely on the local setup script in production.
- Run a persistent queue worker and configure the system scheduler to invoke
  `php artisan schedule:run` every minute.
- Configure and verify provider credentials, webhook URLs/signatures,
  permissions, country coverage, monitoring, and recovery procedures before
  enabling any transaction flow.
- Review admin access, backups, logs, file storage, HTTPS, and security settings.

See `.env.example`, `routes/console.php`, and the files under `docs/` for the
current configuration surface, scheduled jobs, and additional project
background.
