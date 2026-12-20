# Forge 0.7.0 — Authentication integration

## Added
- Browser/API authentication routes for login, refresh, logout, and current identity.
- HttpOnly access/refresh cookie issuance through the existing cookie policy.
- CSRF and rate-limit middleware on authentication state-changing endpoints, including a tighter IP/account login throttle.
- Session identifiers bound into access JWTs, with server-side active-session checks.
- Logout revocation of access JWT, refresh-token family, and linked sessions.

## Required setup
1. Apply migrations `001` through `004` in order.
2. Provision users in the `users` table with `Password::hash()`; never store plaintext passwords.
3. Set a unique `APP_KEY`, `JWT_ISSUER`, `JWT_AUDIENCE`, and production `COOKIE_SECURE=true`.
4. Obtain a CSRF token from `/csrf` before login, refresh, and logout.
5. Keep `AUTH_RETURN_TOKENS=false` for browser applications.

## Verification boundary
The existing CLI unit suite and PHP syntax checks can run without a database. Full login, refresh concurrency/reuse, session revocation, MySQL isolation, Apache/Laragon cookie behavior, and load tests require a configured MySQL/MariaDB and HTTP integration environment and are not claimed as verified by this package.
