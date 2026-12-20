## 0.10.0 — Production configuration guardrails
- Added fail-closed production configuration checks for HTTPS APP_URL, APP_DEBUG=false, secure cookies, strong APP_KEY, JWT issuer/audience, exact host allowlist, non-root DB account and disabled browser token responses.
- Added/updated the deployment configuration checker.
- Malformed JSON request bodies return HTTP 400.
- Unexpected exception responses avoid exposing detailed traces to clients and use a correlation reference for private diagnostics.
- Updated the production readiness guide and HTML documentation inventory. External infrastructure, database, browser, concurrency and load verification remain deployment gates.

## 0.9.0 — Security verification and runtime hardening
- Scoped authentication cookies to the APP_URL path for safe subfolder deployments.
- Restricted SameSite cookie values and rejected SameSite=None without Secure.
- Added MySQL integration checks for refresh-token replay, family/session revocation, nested transaction rollback and query profiling.
- Added an explicit integration-test skip when FORGE_TEST_DSN is not configured.
- Expanded portable regression coverage for subfolder cookie paths.

# Initial framework foundation

- Custom application boot and dependency container.
- Shared router, request and response abstractions.
- PDO database service with strict prepared statements, transaction helper, insert/update helpers, query builder and pagination helper.
- Cookie utilities, double-submit CSRF middleware, secure response headers, JWT HS256 issue/verify, hashed opaque refresh-token storage and rotation, password helper, validator, honeypot, timing check, rate limiter and upload guard.
- JSON API route examples and a small interactive security lab.
- Getting started, architecture, API and security documentation.


## 0.2.0
- Use APP_URL as the single source of truth for URL generation and subdirectory routing.
- Add url(), asset() and app_base_path() helpers.
- Normalize incoming request paths for subfolder deployments.
- Update demo forms, assets, links and API fetches for mounted deployments.
- Add a protected root front controller and Apache rules for Laragon localhost subfolders.
- Compare CSRF Origin against the configured origin (scheme/host/port), not the APP_URL path.

## 0.3.0 — performance and core reliability
- Router now indexes routes by HTTP method and compiles patterns once at registration, reducing unrelated route scans.
- Literal route path characters are regex-escaped; named parameters remain supported.
- Added PATCH and OPTIONS registration and HEAD-to-GET fallback with an empty response body.
- Environment files are loaded once per process instead of being reread on every Application construction.
- Database query count and cumulative execution time are tracked; optional slow-query logging records SQL text but never bound parameter values.
- Debug responses expose Server-Timing and X-Forge-DB-Queries; these diagnostics are disabled when APP_DEBUG is false.
- Nested database transactions now use depth-specific savepoints. UPDATE rejects an empty WHERE clause.
- Added a CLI router microbenchmark (`php bin/benchmark-router.php [iterations]`).

Performance numbers from the CLI microbenchmark are not representative of production HTTP throughput. No MySQL, Apache/Laragon concurrency, or Laravel/CodeIgniter comparison is claimed by this release.


## 0.4.0 - Security + Performance Core
- Added database-backed Authentication and refresh-token family rotation/reuse revocation.
- Added explicit permission and tenant guard helpers.
- Added file/Redis cache adapters and Redis fixed-window rate limiter.
- Added keyset pagination and configuration cache command.
- Added deployment configuration checker and CLI dispatch smoke test.
- Disabled demo login by default and outside local environments.
- Added auth-cookie helpers and security/performance documentation.

## 0.5.0 - Security Kernel Hardening
- Added RFC 6238 TOTP primitives, encrypted MFA secret storage helpers, enrollment/confirmation/disable methods, and optional TOTP verification in password authentication.
- Added single-use hashed password-reset tokens; successful reset revokes refresh tokens.
- Added server-side session/device inventory and session-family revocation helpers.
- Added JWT ID revocation support and middleware integration.
- Added JWT signing key IDs/key-ring support for staged key rotation.
- Added explicit tenant-scoped repository helpers that require an authenticated tenant ID.
- Added request host allowlisting and exact-IP trusted-proxy handling for forwarded client IPs.
- Added migration 003_security_hardening.sql and tests for TOTP vectors and JWT key-ring signing.

These are framework primitives, not a complete account-management product. Applications must provide secure mail delivery, enrollment confirmation UX, recovery policy, CSRF-protected routes, trusted proxy configuration, and operational key rotation procedures.

## 0.6.0 - Identity workflow integration
- Added one-time MFA recovery codes (only hashes are stored; plaintext shown once).
- Added single-use email verification workflow and a mail transport interface with a minimal native adapter.
- Added enumeration-resistant password recovery request facade.
- Password reset now revokes refresh tokens and server-side sessions.
- Authentication can accept a one-time MFA recovery code when TOTP is unavailable.

## 0.7.0
- Integrated login, refresh, logout and current-identity HTTP endpoints.
- Added per-IP/per-account login throttling and CSRF enforcement on auth state changes.
- Bound access JWTs to server-side sessions and enforced active session checks.
- Revoked linked sessions on refresh-token reuse; logout revokes access JWT and refresh family.
- Documented browser-cookie and bearer-token configuration and verification boundaries.

## 0.8.0 — Authentication verification and performance baseline
- Hardened JWT compact serialization and base64url canonical validation.
- Enforced strict JWT claim types, subject presence, and token time ordering.
- Fixed JWT key-ring-only configuration so legacy APP_KEY is not required when a valid active key ring is configured.
- Added adversarial JWT and authentication middleware regression tests.
- Documented repeatable CLI performance measurement and explicit integration-test boundaries.
