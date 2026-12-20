# Security model and deployment checklist

Forge uses defense in depth. No single sanitizer, JWT, WAF, or framework makes an application secure.

## Required production configuration
- Serve only over HTTPS. Set `COOKIE_SECURE=true`; use a valid TLS certificate.
- Generate a unique secret: `php bin/keygen.php`; set it as `APP_KEY`. Never commit `.env`.
- Set `APP_DEBUG=false`; keep logs outside the web root and restrict filesystem permissions.
- Point the web server document root at `public/`, never the project root.
- Use a least-privilege database account. Do not use MySQL root in production.
- Restrict database/network access; encrypt backups and test restores.
- Keep PHP and dependencies patched; run `composer audit` when dependencies are added.
- Add CSP nonces/hashes before allowing inline scripts; current demo policy intentionally blocks inline code.
- Use a trusted proxy allowlist before trusting forwarded IP headers.
- Configure request body, upload size, execution-time and concurrency limits at web server/PHP level.

## Cookies, CSRF and JWT
Browser authentication cookies must be `Secure`, `HttpOnly`, `SameSite=Lax` or `Strict`, narrowly scoped, and never readable by JavaScript. The CSRF cookie is intentionally readable to the browser so the client can echo it in a header; it is not an authentication credential. Validate it on every unsafe cookie-authenticated request. Check `Origin`/`Referer` as an additional defense for browser routes. SameSite alone is not CSRF protection.

JWTs are signed HS256 with a secret key of at least 32 random characters. Keep claims minimal, validate algorithm, signature, issuer, audience, `nbf`, and `exp`. Use short access-token lifetimes. Rotate refresh tokens, store only hashes, detect reuse, and revoke token families on reuse. Never put tokens in URLs or localStorage. For multi-service deployments, prefer asymmetric signing with key rotation and a vetted JOSE library.

## SQL injection
Use prepared statements for all values. Dynamic table/column/order identifiers cannot be parameter-bound; use strict allowlists. Never concatenate user input into SQL. `Database::update()` accepts a developer-authored WHERE fragment; never construct that fragment from request input.

## XSS
Escape at output for the exact context (HTML text, HTML attribute, URL, JavaScript, CSS). `Security::escape()` is HTML-text/attribute escaping only. Do not treat strip_tags as an XSS defense. Prefer textContent over innerHTML in JavaScript. Keep CSP restrictive.

## Other controls
- Rate-limit by account and IP, with shared storage for multi-node deployments.
- Honeypots and form timing are supplemental bot signals, not access controls.
- Validate authorization on every request and object; never trust client-supplied user IDs or roles.
- Validate uploaded files by content/MIME, size, extension allowlist, image decode and malware scanning where appropriate. Store outside public and serve through authorization checks.
- Prevent SSRF with destination allowlists, DNS/IP checks (including redirects), and network egress restrictions.
- Log security events without passwords, tokens, session IDs, personal data, or raw request bodies.
- Add audit logs, alerting, backup recovery and incident response procedures.

## Current starter limitations
This release is a secure-oriented foundation/demo, not a security certification. Demo login uses a hard-coded demo identity and must not be used as real authentication. Refresh-token rotation is a building block; production flows must add token-family reuse detection, logout/revocation policy, device management and atomic issuance. The SQL rate limiter is a simple shared store; at high traffic move counters to Redis and clean expired rows. Add comprehensive integration/fuzz tests and independent security review before production.

## Performance diagnostics and sensitive data

Slow-query logging is controlled by `DB_SLOW_QUERY_MS` (default 250 ms; set to `0` to disable). It logs SQL text but not bound parameter values. Avoid embedding secrets or personal data directly into SQL string literals. Debug response timing headers are enabled only when `APP_DEBUG=true`; production deployments must set `APP_DEBUG=false`.


## 0.4.0 additions and remaining requirements

- `Authentication` verifies database-backed user passwords using `Password`, and issues short-lived JWT plus opaque refresh tokens. It expects the `users` table from migration `002_security.sql`.
- `RefreshTokens` stores only SHA-256 token hashes, rotates single-use tokens, and revokes a token family if a consumed token is reused. Keep refresh tokens in HttpOnly cookies; use `Security::setAuthCookies()` and `clearAuthCookies()`. Cookie-authenticated unsafe methods still require CSRF protection.
- `Authorization::requireTenant()` is a guard helper, not automatic tenant scoping. Every tenant-owned query must include a tenant predicate derived from authenticated server-side identity. Never trust a tenant ID supplied by the request.
- `RedisRateLimiter` provides atomic fixed-window limits when ext-redis and a shared Redis server are configured. Database RateLimiter remains available.
- `FileCache` is local-host cache only; `RedisCache` is the shared cache adapter. Do not store authorization decisions or sensitive responses without identity-aware keys and explicit invalidation.
- `bin/check-deployment.php` is a static configuration check; it cannot verify actual Apache access behavior, TLS, proxy configuration, file permissions on every host, or database grants.

Still required before production: MFA/passkeys, password reset and email verification workflows, session/device inventory, JWT revocation strategy, login throttling policy, trusted-proxy/host validation, tenant-scoped repositories, malware scanning/image re-encoding, key rotation, backup restore drills, and independent security review.

## 0.5.0 hardening primitives

Apply `database/migrations/003_security_hardening.sql` after the earlier migrations. `Authentication` supports optional TOTP verification when an enabled `user_mfa` row exists. Use `beginTotpEnrollment()`, show the secret only once over an authenticated TLS session, then call `confirmTotpEnrollment()` with a valid code. Protect enrollment and disable endpoints with recent re-authentication and CSRF. Store and deliver password-reset tokens only through a trusted mail provider; responses to reset requests should not disclose whether an account exists. `PasswordReset::consume()` is single-use and revokes refresh tokens.

`SessionManager` provides server-side session inventory and per-device/all-device revocation. `JwtRevocation` can revoke a JWT `jti`; wire it into `AuthMiddleware` and provide it through the container. JWT key rotation supports `JWT_KEYS` as a JSON object mapping key IDs to secrets and `JWT_ACTIVE_KID` for new tokens. Retain old verification keys until all tokens signed by them have expired, then remove them. Never commit key material.

Set `APP_ALLOWED_HOSTS` to a comma-separated exact hostname allowlist. Set `TRUSTED_PROXIES` only to exact IP addresses of reverse proxies you operate; do not trust arbitrary forwarded headers. `TenantRepository` requires an authenticated tenant ID from trusted server-side identity context. Use it for every tenant-owned table and ensure tenant_id is indexed. It does not automatically scope arbitrary SQL or existing models.

These helpers require application-level routes, authorization, CSRF, mail delivery, recovery-code policy, monitoring, and integration tests. MFA secrets are encrypted using a key derived from APP_KEY; rotating APP_KEY therefore requires a planned re-encryption procedure for stored MFA secrets.

## Identity workflows (0.6.0)
- Apply `database/migrations/004_identity_workflows.sql` after migrations 001-003.
- `RecoveryCodes::replace()` returns plaintext codes once; display them once and ask users to store them securely. Never log or email them. `consume()` is single-use and transaction-locked.
- `EmailVerification` and `PasswordRecoveryWorkflow` require an injected `Forge\\Mail\\Mailer`. `NativeMailer` is a basic PHP `mail()` adapter; for production, implement `Mailer` with an authenticated SMTP/API provider, delivery monitoring and bounce handling.
- Configure HTTPS base URLs. Verification/reset tokens are bearer secrets: do not log query strings, set Referrer-Policy, and exchange them promptly for a server-side completion flow.
- The framework does not automatically enforce email verification at login; applications must require `email_verified_at` according to their account policy.
- Rate-limit reset and verification requests by account and IP, return generic public responses, and avoid revealing whether an email exists.

## Browser/API authentication integration (0.7.0)

Forge exposes `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout`, and protected `GET /auth/me`. The login, refresh, and logout endpoints require the double-submit CSRF token and are rate-limited. Obtain a CSRF token from `GET /csrf`, then send the cookie and its value in `X-CSRF-Token` for unsafe requests.

Browser mode stores the short-lived access JWT and opaque rotating refresh token in HttpOnly cookies. Set `COOKIE_SECURE=true` behind HTTPS. Keep `COOKIE_SAMESITE=Lax` or stricter where your application flow permits. Do not enable `AUTH_RETURN_TOKENS` for browser applications; it is intended only for explicitly designed bearer-token clients.

Access tokens include a session identifier when the session manager is available. Protected requests check the JWT revocation table and the server-side session state. This adds database reads to authenticated requests; measure this cost under realistic load rather than disabling revocation checks. Logout revokes the presented access token and the associated session; when the refresh cookie is present, its refresh-token family and linked sessions are revoked as well.

These routes are a baseline integration, not a complete account lifecycle. Applications must still implement registration policy, email-verification enforcement, password-recovery delivery, MFA enrollment/recovery UX, account lockout policy, and authorization policies. The demo login route is not a substitute for real user provisioning.
