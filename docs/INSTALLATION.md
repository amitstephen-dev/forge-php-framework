# Installation

## Requirements
- PHP 8.3+ with PDO, PDO MySQL, JSON, OpenSSL and Fileinfo.
- MySQL 8+ or a supported MariaDB release.
- Apache with `mod_rewrite` and `AllowOverride All` for the `.htaccess` installation modes.

## Local development: PHP built-in server
1. Create an empty database, e.g. `forge_demo`.
2. Copy `.env.example` to `.env` and enter database credentials.
3. Set `APP_URL` to the exact URL at which the app is mounted, without a trailing slash. For example `http://127.0.0.1:8080`.
4. Generate an application secret with `php bin/keygen.php` and put it in `APP_KEY`.
5. Run `php bin/migrate.php`.
6. Start `php -S 127.0.0.1:8080 -t public`.
7. Browse to `http://127.0.0.1:8080`.

The built-in PHP server is for development only.

## Apache / Laragon: virtual host
Set the site's document root to this project's `public` directory. Set `APP_URL=http://forge.test`. Ensure `mod_rewrite` is enabled and `AllowOverride All` is configured. The public/.htaccess file handles front-controller routing.

## Apache / Laragon: localhost subfolder
For a Laragon project at `E:\\laragon\\www\\forge-php-framework`:
1. Keep the `public` directory and its `index.php` in place.
2. Keep the root `index.php` shim and root `.htaccess` supplied with the framework.
3. Set `APP_URL=http://localhost/forge-php-framework` in `.env` (no trailing slash).
4. Open `http://localhost/forge-php-framework/`.

The root `.htaccess` denies direct requests to framework source, configuration, storage, tests, documentation, migrations and dependency files. It exposes the public assets through `/assets/...` and sends application routes through the root front controller. This mode requires Apache `mod_rewrite`, `AllowOverride All`, and support for the `[END]` rewrite flag (Apache 2.4+). Do not remove the deny rules or expose this project directory through another web server configuration.

## APP_URL behavior
`APP_URL` is the single source of truth for the application mount URL. URL helpers `url('/path')` and `asset('file.css')` prepend its path component automatically. Incoming request paths are normalized by removing that same mount path before route matching. Keep `APP_URL` aligned with the actual scheme, host, optional port and subdirectory used by the browser.

## Production
Use HTTPS, `COOKIE_SECURE=true`, `APP_DEBUG=false`, a dedicated DB user, private writable `storage` directories, restrictive filesystem permissions, a patched PHP runtime, backups, monitoring and an explicit deployment secret manager. Prefer a virtual host whose document root is `public/`. Do not ship `.env`, tests, docs, migrations or source code as public web files; only `public/` should be exposed.
