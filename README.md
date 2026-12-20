# Forge PHP Framework

**Current package: 0.10.0** · PHP 8.3+ · MySQL/MariaDB · PDO

Forge is a modular PHP framework foundation for building server-rendered web applications and JSON APIs. It emphasizes explicit application structure, security-conscious defaults, predictable URL handling, and performance-aware core services.

> **Project status:** Forge is an evolving framework foundation, not a security-certified product. Features listed below indicate code included in this release; they do not mean every deployment integration or production verification gate has passed. Review the [security documentation](docs/SECURITY.md) and [production readiness checklist](docs/PRODUCTION_READINESS.md) before using it with real user data.

## Highlights

- **Core:** application bootstrap, dependency container, request/response abstractions, method-indexed router, route parameters, and shared helpers.
- **Deployment paths:** `APP_URL` is the single source of truth for URL and asset generation and subdirectory-aware routing (including localhost/Laragon setups).
- **Database:** PDO wrapper, prepared-query support, query builder, transactions with nested savepoints, pagination, cursor/keyset pagination, query profiling, and tenant repository helpers.
- **Authentication primitives and endpoints:** login, refresh, logout and current-identity endpoints; password handling; JWT access tokens; hashed refresh-token rotation and reuse-triggered family revocation; server-side sessions and JWT revocation.
- **Identity workflows:** TOTP MFA, recovery codes, password-reset and email-verification primitives, plus a pluggable mail transport contract.
- **Security controls:** CSRF middleware, input validation, login/API rate limiting, host allowlisting, trusted-proxy-aware client IP handling, upload checks, and production configuration guardrails.
- **Caching and operations:** file and Redis cache adapters, Redis rate limiter, configuration cache command, key generation, SQL migration runner, deployment checker, and CLI router benchmark.
- **Developer guidance:** Markdown guides and a browsable [HTML documentation site](docs/index.html).

See [the complete feature inventory and limitations](docs/index.html#inventory) for what is included and what remains incomplete or requires environment-specific verification.

## Requirements

- PHP 8.3 or newer
- PDO and PDO MySQL extensions
- JSON, OpenSSL and Fileinfo extensions
- MySQL or MariaDB
- Optional Redis service and PHP Redis extension when using Redis adapters
- Apache with rewrite support or an appropriately configured equivalent web server

The exact supported database, Redis, web-server and browser version matrix has not yet been certified. Verify against your deployment target.

## Quick start

1. Clone or download this repository into your local web workspace.
2. Point the web server document root to the project's `public/` directory. Do not expose the project root as the public document root.
3. Copy `.env.example` to `.env` and set a unique application key and your local database settings.
4. Create the database and apply the SQL migrations in order using the documented migration workflow.
5. Install dependencies if/when your application adds Composer packages, then run the portable test suite.

```bash
cp .env.example .env
php bin/keygen.php
php bin/migrate.php
php tests/run.php
```

The commands above assume a Unix-like shell. On Windows/Laragon, copy the file manually and run the PHP commands from the project directory using the Laragon terminal. Review [Installation](docs/INSTALLATION.md) and [Getting Started](docs/GETTING_STARTED.md) for the full setup, database and subfolder instructions. Do not copy the example key into a deployed environment.

## Configuration and deployment

`APP_URL` controls public URL generation and base-path routing. Set it to the exact scheme, host and mount path used by the application. For production, configure HTTPS, a strong secret key, secure cookies, exact allowed hosts, trusted proxy IPs, JWT issuer/audience, and a least-privilege database account. The deployment checker can catch selected unsafe settings; it cannot validate your entire infrastructure.

Read [Production Readiness](docs/PRODUCTION_READINESS.md) before deployment.

## Tests and verification

Run the portable checks:

```bash
php tests/run.php
```

Optional checks include:

```bash
php tests/load-smoke.php 10000
php bin/check-deployment.php
```

Database integration tests require a dedicated disposable MySQL test database configured with `FORGE_TEST_DSN`, `FORGE_TEST_DB_USERNAME`, and `FORGE_TEST_DB_PASSWORD`:

```bash
php tests/mysql-integration.php
```

Portable tests are not penetration tests, production load tests, multi-process concurrency proofs, or verification of Apache/Laragon and browser behavior. See the production-readiness checklist for remaining gates.

## Documentation

- [HTML documentation](docs/index.html)
- [Installation](docs/INSTALLATION.md)
- [Getting started](docs/GETTING_STARTED.md)
- [Architecture](docs/ARCHITECTURE.md)
- [API notes](docs/API.md)
- [Security](docs/SECURITY.md)
- [Production readiness](docs/PRODUCTION_READINESS.md)
- [Changelog](docs/CHANGELOG.md)
- [Release notes](docs/)

## Current limitations

Forge does not yet provide a full ORM or relationship system, schema builder, migration status/rollback engine, complete reusable frontend component library, OpenAPI generation, OAuth/API-key provider, comprehensive observability pipeline, deployment automation, or a certified production security posture. Tenant isolation must be enforced throughout application queries and policies; helper classes do not automatically secure arbitrary data access. See the full inventory for additional boundaries.

## Contributing

Bug reports, reproducible security findings, documentation improvements and focused pull requests are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request. Please do not publish live secrets, personal data or exploit details in public issues.

## License

No licence has been assigned yet. Until a licence file is added, do not assume permission to redistribute, modify or use this code beyond rights granted by applicable law. A repository owner should choose and add a licence before inviting external contributions.

---

Maintained by **Amit Stephen**. Repository: `forge-php-framework`.
