# Construction ERP

Construction ERP is a web-based construction management application built with CodeIgniter 4. It provides a central workspace for managing projects, construction sites, clients, vendors, users, bills, expenses, documents, milestones, and approvals.

## Features

- Dashboard with project, site, bill, and expense summaries
- Project and construction-site management
- Project and site teams, documents, photos, and milestones
- Client and vendor management
- Bill creation, GST calculations, payments, and PDF export
- Expense recording, categories, attachments, and approval workflow
- User and role-based administration
- Profile and application settings
- Session-based authentication

## Technology Stack

- PHP 8.2+
- CodeIgniter 4
- MySQL/MariaDB
- MySQLi
- AdminLTE 4
- Bootstrap 5
- Dompdf
- PHPUnit 10/11

## Requirements

- PHP 8.2 or newer
- PHP extensions: `intl`, `mbstring`, and `mysqli`
- MySQL or MariaDB
- Composer
- Apache or the PHP development server

Optional PHP extensions:

- `curl`
- `dom`
- `gd` or `imagick`
- `fileinfo`

## Installation

### 1. Clone or copy the project

Place the project in your web server directory, for example:

```text
C:\wamp64\www\construction
```

### 2. Install PHP dependencies

```powershell
cd C:\wamp64\www\construction
composer install
```

### 3. Create the environment file

Copy the example environment file:

```powershell
Copy-Item env .env
```

Set the application environment and database values in `.env`:

```ini
CI_ENVIRONMENT = development

app.baseURL = http://localhost:8080

database.default.hostname = localhost
database.default.database = construction_erp
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = 3306
```

You may also set `database.default.charset` and `database.default.DBCollat` if required.

### 4. Create the database

Create an empty MySQL/MariaDB database:

```sql
CREATE DATABASE construction_erp
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
```

### 5. Run migrations

```powershell
php spark migrate
```

### 6. Seed initial data

```powershell
php spark db:seed ErpSeeder
```

The seeder creates sample categories and records and the default administrator account:

```text
Email: admin@construction.local
Password: Admin@123
```

Change the default password immediately after the first login.

## Running the Application

### PHP development server

```powershell
php spark serve --host localhost --port 8080
```

Open:

```text
http://localhost:8080
```

The dashboard is available at:

```text
http://localhost:8080/dashboard
```

### WAMP/Apache

Configure an Apache virtual host or alias to point to the project's `public` directory:

```text
C:\wamp64\www\construction\public
```

Do not expose the project root as the web document root. The public directory contains the front controller and public assets.

## Main Routes

| Area | URL |
|---|---|
| Login | `/login` |
| Dashboard | `/dashboard` |
| Projects | `/projects` |
| Construction sites | `/sites` |
| Bills | `/bills` |
| Expenses | `/expenses` |
| Clients | `/clients` |
| Vendors | `/vendors` |
| Users | `/users` |
| Settings | `/settings` |
| Profile | `/profile` |

Most application routes require authentication. User-management and settings routes require the `Admin` role.

## Database Commands

Run all pending migrations:

```powershell
php spark migrate
```

Check migration status:

```powershell
php spark migrate:status
```

Roll back the latest migration batch:

```powershell
php spark migrate:rollback
```

Run the ERP seed data:

```powershell
php spark db:seed ErpSeeder
```

## Testing

The PHPUnit configuration is located in `phpunit.dist.xml`.

Run the test suite:

```powershell
vendor\bin\phpunit
```

Or:

```powershell
composer test
```

Tests use the SQLite in-memory configuration by default for the testing database group.

## Project Structure

```text
app/
  Config/         Application, database, routing, and security configuration
  Controllers/    HTTP request handlers
  Database/
    Migrations/   Database schema migrations
    Seeds/        Initial and sample data
  Filters/        Authentication and authorization filters
  Models/         Database and business-data models
  Views/          Server-rendered application views
public/           Web document root and public assets
system/           CodeIgniter framework files
tests/            PHPUnit tests
writable/         Logs, cache, sessions, and generated uploads
vendor/           Composer dependencies
```

## Security Notes

- Keep CSRF protection enabled.
- Set a strong database password.
- Change the seeded administrator password after installation.
- Configure `encryption.key` in `.env` for production deployments.
- Set `CI_ENVIRONMENT = production` in production.
- Use HTTPS and appropriate file-upload restrictions.
- Ensure `writable/` is writable by the web server but not publicly accessible.

## Troubleshooting

### Database connection errors

Verify MySQL/MariaDB is running and confirm the `.env` database host, name, username, password, and port.

### Missing PHP extensions

Enable `intl`, `mbstring`, and `mysqli` in your active `php.ini`, then restart Apache or the PHP server.

### Permission errors

Ensure the web server account can write to:

```text
writable/
writable/cache/
writable/logs/
writable/session/
writable/uploads/
```

### 404 for application routes

Confirm Apache has mod_rewrite enabled and that the request is served from the `public` directory. The PHP development server can be started through `php spark serve` for local development.
