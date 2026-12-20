# Forge 0.10.0 — Production Configuration Guardrails

## Purpose

This release adds fail-closed production configuration validation and safer malformed-request handling. It is a production-readiness candidate, **not a declaration that Forge is production-ready or security-certified**.

## Changes

- `ProductionConfig` validates production-only requirements when the application boots: HTTPS `APP_URL`, `APP_DEBUG=false`, secure cookies, a strong `APP_KEY`, explicit JWT issuer/audience, exact host allowlist, non-root DB account, and disabled browser token responses.
- The deployment checker reports the same key production configuration gaps.
- Malformed JSON request bodies return HTTP 400 instead of silently becoming empty input.
- Unexpected exceptions are logged with a correlation reference and exception class, not the full exception text/trace that can contain SQL or sensitive values. Detailed exception traces should be sent only to a separately secured error-monitoring integration with deliberate redaction.

## Upgrade

1. Back up the existing project and database.
2. Extract this release separately and compare local application changes before merging.
3. For production, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-exact-host/optional-subfolder`, `COOKIE_SECURE=true`, `APP_ALLOWED_HOSTS=your-exact-host`, a unique 64+ character `APP_KEY`, explicit `JWT_ISSUER` and `JWT_AUDIENCE`, a dedicated least-privilege `DB_USERNAME`, and `AUTH_RETURN_TOKENS=false` for the bundled cookie routes.
4. Configure TLS, web-server request limits, filesystem permissions, database grants, backups, monitoring, and proxy trust outside the framework.
5. Run `php tests/run.php`, `php bin/check-deployment.php`, and `php tests/mysql-integration.php` with a dedicated MySQL test database.

## Verification boundary

Portable tests and syntax checks are not substitutes for MySQL/MariaDB integration, Redis integration, multi-process refresh-token race tests, browser cookie/CSRF tests, Apache/Laragon tests, vulnerability scanning, penetration testing, backup restore drills, or realistic HTTP load tests. Those remain release gates before a production deployment.
