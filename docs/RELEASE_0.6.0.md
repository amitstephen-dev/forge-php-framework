# Forge 0.6.0 - Identity workflow integration

## Added
- One-time MFA recovery codes. Only password hashes are stored; plaintext codes are returned once.
- TOTP login fallback using one unused recovery code.
- Email verification tokens with single-use consumption.
- `Mailer` interface and a minimal `NativeMailer` adapter.
- Enumeration-resistant password recovery request facade.
- Password reset revokes refresh tokens and active server-side sessions.
- Tenant repository delete operation applies the authenticated tenant predicate.

## Upgrade
1. Back up the database.
2. Apply migrations 001 through 004 in order. Migration 004 adds `users.email_verified_at` and the recovery/verification tables.
3. Configure an authenticated mail transport implementing `Forge\\Mail\\Mailer` for production.
4. Add application routes with CSRF protection where cookie-authenticated and rate limits for login, MFA, verification and recovery endpoints.
5. Require verified email in application policy where appropriate; this release does not force it globally.

## Important limitations
- `NativeMailer` relies on PHP `mail()` and is not a full SMTP client. Use a maintained SMTP/API adapter for production.
- Recovery codes must be shown once and stored by the user; do not log or email them.
- The framework cannot infer tenant identity. Only construct `TenantRepository` with a tenant ID loaded from authenticated server-side identity, never from an arbitrary request parameter.
- Live MySQL concurrency tests, actual mail delivery, multi-tenant integration tests and production load tests remain required.
