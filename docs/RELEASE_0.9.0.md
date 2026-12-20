# Forge 0.9.0 — Security Verification and Runtime Hardening

## Focus

This release adds repeatable database-backed checks for refresh-token replay, session-family revocation, nested transaction rollback, and query instrumentation. Authentication cookies now follow the `APP_URL` path, so a Forge installation under a localhost subdirectory does not send its authentication cookies to unrelated applications on the same host. Cookie `SameSite` values are constrained to `Lax`, `Strict`, or `None`; `None` requires `Secure`.

## Tests

Run the portable suite:

```bash
php tests/run.php
```

Run the MySQL integration suite against a dedicated disposable test database:

```powershell
$env:FORGE_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=forge_test;charset=utf8mb4'
$env:FORGE_TEST_DB_USERNAME = 'forge_test'
$env:FORGE_TEST_DB_PASSWORD = '...'
php tests/mysql-integration.php
```

The integration suite creates temporary InnoDB tables on its connection and does not modify application tables. It requires `pdo_mysql` and MySQL/MariaDB with InnoDB support. It is not a multi-process concurrency test: true simultaneous refresh races still need a multi-worker test runner.

## Security notes

- Keep `COOKIE_SECURE=true` in production and serve the application over HTTPS.
- Use a narrow `APP_URL` and verify cookie paths when deploying in a subfolder.
- Do not set `COOKIE_SAMESITE=None` unless cross-site cookie use is genuinely required and HTTPS is enforced.
- Keep access tokens short-lived and refresh tokens server-side revocable.
- Use least-privilege database credentials and a dedicated test database for integration checks.

## Performance notes

The query profiler counts statements and accumulated execution time. Profiling adds a small per-query timing cost; disable slow-query logging with `DB_SLOW_QUERY_MS=0` when not needed. No production throughput claim is made by this release. Measure HTTP p50/p95/p99, error rate, memory, and database load under the same workload before comparing frameworks.

## Verification boundary

The portable test suite can run without a database driver. The MySQL integration suite is separate and must be run in an environment with `pdo_mysql`. This release does not claim full penetration-test coverage, multi-process race proof, Redis outage proof, or production certification.
