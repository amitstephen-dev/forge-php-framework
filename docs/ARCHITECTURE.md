# Architecture decisions

Forge is a modular monolith. HTTP and API requests share one router, container, middleware pipeline, database abstraction and security primitives. Applications may render HTML or return JSON. The public directory is the only document root.

## Request lifecycle
Web server -> `public/index.php` -> Composer autoload -> Application boot -> environment/config -> route match -> middleware chain -> controller/action -> Response -> security headers -> output.

## Trust boundaries
- Treat all request data, headers, cookies, filenames and database values as untrusted.
- Authorization is enforced server-side per action and per record.
- SQL parameters carry values; identifiers are validated separately.
- Browser cookies are ambient credentials, so unsafe browser requests require CSRF validation.
- API bearer tokens are explicit credentials; CORS is opt-in and allowlisted.
- Storage and logs are private, outside `public/`.

## Extension rules
Prefer services and constructor injection. Keep controllers thin. Put business rules in application services. Use migrations for schema changes. Add tests for security boundaries and failure cases. Avoid global mutable state except the documented `app()` service locator convenience.

## Performance instrumentation (0.3.0)

The router groups routes by HTTP method and compiles escaped route patterns at registration. `Env::load()` caches the fact that a given environment file has been read for the lifetime of the PHP process. The database wrapper exposes `queryStats()` (query count and cumulative execution time) and logs slow SQL when `DB_SLOW_QUERY_MS` is positive. Bound parameter values are deliberately excluded from slow-query logs. With `APP_DEBUG=true`, responses include `Server-Timing` and `X-Forge-DB-Queries`; disable debug in production. `DB_PERSISTENT` is opt-in and defaults to false because persistent connection behavior depends on the hosting environment and must be load-tested before enabling.

Run `php bin/benchmark-router.php` for a repeatable CLI microbenchmark of route dispatch. It does not measure network, PHP-FPM/Apache, database, concurrency, or full application throughput.
