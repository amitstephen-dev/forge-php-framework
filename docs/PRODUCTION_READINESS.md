# Production readiness gate

Forge must not be declared production-ready solely because its unit tests pass. Treat the following as release blockers and record evidence for each deployment target.

## Required gates

- [ ] Production config guard passes with actual secrets and hostnames.
- [ ] Apache/Nginx document root points to `public/`; private project files are not remotely retrievable.
- [ ] HTTPS/TLS, HSTS policy, trusted proxy list, host allowlist, request-size/time/concurrency limits verified.
- [ ] MySQL migrations run on the supported MySQL and MariaDB versions; least-privilege grants verified.
- [ ] Authentication, MFA, recovery, email verification and session lifecycle integration tests pass.
- [ ] Concurrent refresh-token rotation/replay tests run with multiple processes and prove family/session revocation.
- [ ] CSRF, cookie flags/path, CORS policy (if enabled), logout and browser behavior verified in supported browsers.
- [ ] Cross-tenant authorization tests cover every tenant-owned read/write path.
- [ ] Redis rate-limit/cache outage behavior and multi-node consistency verified, if Redis is enabled.
- [ ] Upload tests include MIME spoofing, polyglots, oversized files, path traversal, image decode/re-encode and malware scanning integration.
- [ ] Secrets and PII are redacted from logs; audit log access/retention and alerting configured.
- [ ] Backup encryption and restore drill completed; recovery objectives documented.
- [ ] Dependency/static analysis, fuzzing, DAST and independent security review completed.
- [ ] HTTP load test records p50/p95/p99 latency, throughput, error rate, memory and database utilization at expected peak and stress levels.

## Support policy

Publish the exact PHP, MySQL/MariaDB, Redis, web-server and browser versions tested. Keep a patch process for PHP/runtime and dependencies. Security review and performance evidence must be repeated for material changes.
