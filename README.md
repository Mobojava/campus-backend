# Arad — University Welfare, Administrative, and Student Services

Arad is a Laravel-based campus management system for student services, dormitory and guest requests, support tickets, hall reservations, announcements, and university tournaments. It includes a Filament administration panel and a REST API for mobile and web clients.

## Features

- Student registration, authentication, profile management, and password changes
- Dormitory and guest request management
- Support ticket categories and public or authenticated ticket workflows
- Hall schedules, availability, reservations, and cancellation
- In-app notifications and notification preferences
- Android application version checks and APK downloads
- Team and tournament management, match results, brackets, standings, and invitations
- Filament-based staff and super-administrator panels
- Student account import, role management, and staff activity reports
- SAMAD authentication support
- Jalali/Persian date support

## Technology Stack

- PHP 8.3 or newer (PHP 8.4 recommended)
- Laravel 13
- Filament 5
- Laravel Sanctum
- Spatie Laravel Permission
- MySQL
- Composer
- Node.js and npm
- Vite and Tailwind CSS
- PHPUnit

## Prerequisites

Before getting started, install:

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL
- Required PHP extensions, including `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, and `curl`

## Local Development Setup

### 1. Install Dependencies

```bash
composer install
```

### 2. Create the Environment File

Windows:

```powershell
Copy-Item .env.example .env
```

Linux or macOS:

```bash
cp .env.example .env
```

Create a MySQL database named `campus_services`, then update the following values in `.env`:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campus_services
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

Set a secure initial super-administrator password when running in a non-local environment:

```dotenv
SUPERADMIN_INITIAL_PASSWORD=your_secure_password
```

### 3. Build the Database

```bash
php artisan migrate --seed
php artisan storage:link
```

The seeder creates the initial accounts and permissions. The current local-development super-administrator credentials may include student number `1001`, national ID `0000000000`, and a password generated or configured by the database seeder. Do not use the local credentials in production.

For a clean local database rebuild:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
```

### 4. Build Frontend Assets

```bash
npm install
npm run build
```

For frontend development with hot reload:

```bash
npm run dev
```

### 5. Start the Application

```bash
php artisan serve
```

By default, the application is available at:

- Web application: `http://127.0.0.1:8000`
- Filament admin panel: `http://127.0.0.1:8000/admin`
- Interactive API documentation: `http://127.0.0.1:8000/docs/api`

To process database-backed queued jobs in a separate terminal:

```bash
php artisan queue:work
```

To run Laravel's scheduler in a separate terminal:

```bash
php artisan schedule:work
```

## API Overview

All API routes are served under `/api`. For the complete and current contract, parameters, authentication requirements, and response examples, use the interactive documentation at `/docs/api`.

| Area | Main Routes | Purpose |
|---|---|---|
| Authentication and account | `/api/auth/methods`, `/api/auth/samad`, `/api/login`, `/api/register`, `/api/me` | Login methods, registration, SAMAD authentication, logout, and account data |
| Categories and tickets | `/api/categories`, `/api/tickets` and related reply and close routes | Browse ticket categories and create or track support requests |
| Dormitories and guests | `/api/dormitories`, `/api/guest-requests`, `/api/guest-requests/status` | View dormitory capacity and submit or track guest requests |
| Halls and reservations | `/api/halls`, `/api/halls/{hall}/slots`, `/api/halls/{hall}/availability`, `/api/reservations` | View hall schedules and availability and manage reservations |
| Notifications and profile | `/api/notifications`, `/api/notification-settings`, `/api/profile` | Poll notifications, update preferences, and manage account profile information |
| App releases | `/api/app/version`, `/api/app/download/{version_code}` | Check application versions and download published APK files |
| Tournaments | `/api/tournaments`, `/api/teams` and related routes | Manage tournament data, teams, invitations, matches, brackets, and rankings |
| Staff reports | `/api/staff/users` and related report routes | View and manage authorized user activity reports |

Some routes are public, while others require a Sanctum bearer token and an active, authorized account.

## Authentication

The API supports password authentication and optional SAMAD authentication. SAMAD login is disabled by default and can be enabled through the environment:

```dotenv
SAMAD_LOGIN_ENABLED=true
```

Protected API routes use Sanctum authentication and may require additional account or permission checks.

## Testing

Run the full test suite:

```bash
php artisan test
```

Run a specific test file:

```bash
php artisan test tests/Feature/ExampleTest.php
```

The repository includes unit and feature tests covering authentication, permissions, reservations, dormitories, notifications, student imports, tournaments, app releases, and the Filament admin panel.

## Code Quality

Format PHP code with Laravel Pint:

```bash
./vendor/bin/pint
```

## API Documentation

Scramble generates interactive API documentation. API documentation is available at `/docs/api`.

For environments where documentation tools should not be publicly accessible:

```dotenv
SCRAMBLE_DEV_TOOLS=false
```

OpenAPI data is also maintained in [`docs/openapi.json`](docs/openapi.json).

Additional documentation:

- [Android Guest API](docs/ANDROID_GUEST_API.md)
- [Android Update API](docs/ANDROID_UPDATE_API.md)
- [Android Update Agent Handoff](docs/ANDROID_UPDATE_AGENT_HANDOFF.md)
- [Pre-Publish Security Checklist](docs/PRE_PUBLISH_SECURITY_CHECK.md)

## Production Deployment

Before deploying:

1. Set `APP_ENV=production` and `APP_DEBUG=false`.
2. Generate a unique `APP_KEY` and keep it private.
3. Set a strong, environment-specific `SUPERADMIN_INITIAL_PASSWORD`.
4. Do not commit `.env`, application keys, passwords, or tokens.
5. Configure a production-ready MySQL database and backup policy.
6. Ensure the PHP process can write to `storage` and `bootstrap/cache`.
7. Run migrations with:

```bash
php artisan migrate --force
```

8. Build and publish frontend assets:

```bash
npm install
npm run build
```

9. Optimize the application:

```bash
php artisan optimize
```

10. Configure the web server to serve the `public` directory.
11. Configure persistent queues and scheduled tasks if the corresponding features are enabled.
12. Configure file-storage permissions and web-server access for uploaded attachments and APK releases.
13. Set `SCRAMBLE_DEV_TOOLS=false` unless API documentation tools are explicitly needed.

## Security Notes

- Keep secrets out of public repositories.
- Use strong and unique administrator passwords.
- Restrict the `/admin` panel and staff permissions appropriately.
- Review and follow [`docs/PRE_PUBLISH_SECURITY_CHECK.md`](docs/PRE_PUBLISH_SECURITY_CHECK.md) before publishing releases.
- Avoid enabling development debugging tools in production.
- Keep dependencies and the PHP runtime up to date.

## License

This project uses the MIT license as declared in `composer.json`.
