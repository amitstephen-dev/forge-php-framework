# Forge 0.8.0 — Authentication verification and performance baseline

## Security changes

- JWT verification now requires canonical base64url segments and rejects malformed JSON, unsupported algorithms, extra segments, invalid claim types, empty subjects, invalid time ordering, and malformed token identifiers.
- JWT key-ring deployments no longer require a legacy `APP_KEY` when a valid `JWT_KEYS` ring and `JWT_ACTIVE_KID` are configured. Keep the active key at least 32 bytes and retain previous keys only for the maximum lifetime of tokens signed with them.
- Added regression coverage for JWT tampering, `alg=none`, malformed serialization, non-integer time claims, key-ring-only configuration, missing credentials, bearer authentication, and ambiguous cookie/bearer credentials.

## Performance verification

Run:

```bash
php bin/benchmark-router.php 100000
php tests/run.php
```

The router benchmark measures in-process CLI dispatch only. It is not a substitute for HTTP load testing and does not measure database, Redis, TLS, PHP-FPM/Apache, or concurrent request behavior.

## Upgrade

This release does not add a database migration. Replace the previous framework files with this release while preserving `.env`, application code, uploads, and database contents. Review the JWT key-ring configuration before deployment.

## Verification boundary

The included automated tests are local PHP tests. They do not prove correctness under concurrent refresh-token rotation, database isolation, Redis failures, real browser cookie behavior, or Apache/Laragon rewrite rules. Run those integration tests in the target environment before production use.
