# API reference

All API responses are JSON. Errors use a stable `error` key; expand to a versioned envelope before public release.

| Method | Path | Purpose | Controls |
|---|---|---|---|
| GET | `/health` | Liveness check | No sensitive details |
| GET | `/csrf` | Get browser CSRF token | No-store response |
| POST | `/api/v1/echo` | Validate JSON transport | DB rate limit + CSRF |
| GET | `/api/v1/private` | Protected demo endpoint | DB rate limit + JWT |

Browser clients send the CSRF value in `X-CSRF-Token` and include same-origin cookies. External clients should send `Authorization: Bearer <JWT>` and must be configured with explicit CORS origins if browser-based cross-origin use is needed.

Do not enable credentialed wildcard CORS. Do not log authorization headers or cookies. Version APIs deliberately; avoid breaking existing clients.

## Authentication endpoints

- `GET /csrf` returns a CSRF token and sets its double-submit cookie.
- `POST /auth/login` accepts `email`, `password`, and optional `totp_code` or `recovery_code`. It sets HttpOnly access and refresh cookies.
- `POST /auth/refresh` rotates the refresh cookie and issues a new access cookie. Reuse detection revokes the refresh-token family.
- `POST /auth/logout` revokes the current access token and session, and revokes the refresh family when its cookie is present.
- `GET /auth/me` requires a valid access token and active server-side session.

All POST endpoints require the CSRF cookie plus `X-CSRF-Token` (or `_csrf` in the request body). Configure `AUTH_RETURN_TOKENS=true` only for clients intentionally using bearer tokens; never store bearer credentials in browser localStorage.
