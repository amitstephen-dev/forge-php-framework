# Forge PHP Framework – quick guide

## Requirements
PHP 8.3+, Composer, PDO MySQL extension, MySQL 8+ or MariaDB, OpenSSL and Fileinfo.

## Install
1. Extract the project. You can use `public/` as the document root, or use the protected root entry point for a Laragon localhost subfolder.
2. Copy `.env.example` to `.env` and configure the database.
3. Generate a secret with `php bin/keygen.php`; put the output in `APP_KEY`.
4. Run `composer install`.
5. Create the database and run `php bin/migrate.php`.
6. Start locally with `php -S 127.0.0.1:8080 -t public`.
7. Visit `http://127.0.0.1:8080/`. Set `APP_URL` to the exact mounted URL (without a trailing slash).

## URL generation and subfolders\n`APP_URL` is the only base URL setting. Use `url('/path')` for application links and `asset('app.css')` for files under `public/assets`. The router strips the configured URL path from incoming requests. See [Installation](INSTALLATION.md) for the Laragon subfolder setup.\n\n## Structure
- `framework/Core`: application, container, request/response and routing.
- `framework/Database`: PDO connection, parameterized queries, transactions and query builder.
- `framework/Security`: cookies, CSRF, JWT, validation, rate limits, honeypot and middleware.
- `framework/Api`: API foundation (routes currently use the shared router and JSON response).
- `app`: application code.
- `routes`: route definitions.
- `database/migrations`: SQL migrations.
- `public`: web assets and canonical front controller. A root shim and restrictive root `.htaccess` also support localhost subfolder installs.
- `storage`: private writable runtime data.
- `tests`: starter unit tests.

## Database example
```php
$db = app(Forge\Database\Database::class);
$rows = $db->table('demo_notes')
    ->where('status', '=', 'published')
    ->orderBy('created_at', 'DESC')
    ->limit(20)
    ->get();
```
Use `Database::run()` with placeholders for all values. Never interpolate request values into SQL.

## Add a route
```php
$router->get('/hello/{name}', fn(Forge\Core\Request $r, string $name) =>
    Forge\Core\Response::json(['hello' => $name])
);
```

## Security helpers
- `Security::escape($value)` for HTML text/attribute contexts.
- `Security::csrfToken()` to render/return a CSRF token.
- `Security::verifyCsrf($request)` for unsafe requests.
- `Security::honeypot($input)` and `Security::validFormTiming($input)` as supplemental bot signals.
- `Validator::validate($input, $rules)` for server-side validation.
- `Jwt::issue()` and `Jwt::verify()` for short-lived signed tokens.
- `RateLimiter::hit($key, $limit, $window)` for shared DB-backed limits.
- `RefreshTokens` stores hashed opaque refresh tokens and rotates them.

## API
- `GET /health`
- `GET /csrf`
- `POST /api/v1/echo` (CSRF + rate-limited)
- `GET /api/v1/private` (JWT auth + rate-limited)

The demo browser API uses cookies and a CSRF header. External clients can use bearer JWTs. Add CORS only for explicit trusted origins; do not use wildcard CORS with credentials.

## Tests
Run `php tests/run.php`. Run `composer test` after installing dependencies.
