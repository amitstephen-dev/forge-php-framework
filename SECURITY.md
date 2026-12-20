# Security Policy

Forge is an evolving framework foundation and has not been independently security-audited or certified. Do not assume that use of Forge alone makes an application secure.

## Reporting a vulnerability

Please do not disclose exploitable vulnerabilities, credentials, personal data, or proof-of-concept attack details in public issues. Contact the repository maintainer privately through the GitHub profile's available contact method. Include the affected version/commit, impact, reproduction details, and any suggested mitigation. Avoid sending real user data or live secrets.

## Deployment guidance

Before handling real user data:

- Read `docs/SECURITY.md` and `docs/PRODUCTION_READINESS.md`.
- Keep `APP_DEBUG=false` and use HTTPS with secure cookies.
- Use strong, unique secrets and a least-privilege database account.
- Restrict allowed hosts and configure trusted proxies with exact addresses.
- Review authentication, CSRF, authorization, tenant boundaries, uploads, logging, backups and rate-limit behavior in the application context.
- Run environment-specific integration, concurrency, browser, infrastructure, vulnerability and load tests.

## Supported versions

Security fixes are currently expected to target the latest published Forge release. A formal support window has not yet been established.
