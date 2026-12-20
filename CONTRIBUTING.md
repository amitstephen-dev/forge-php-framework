# Contributing to Forge

Thanks for helping improve Forge. Contributions should preserve the project's security-first intent and avoid overstating guarantees.

## Before opening an issue

- Search existing issues and documentation.
- Include the Forge version, PHP version, database/server versions, and relevant configuration with secrets removed.
- Provide minimal reproduction steps and expected versus actual behavior.
- For security-sensitive findings, do not publish an exploitable vulnerability in a public issue; contact the maintainer privately first.

## Pull requests

1. Keep changes focused and explain the motivation and compatibility impact.
2. Add or update tests for behavior changes, especially security-sensitive paths.
3. Update relevant Markdown and HTML documentation, feature inventory, and changelog together.
4. Never commit `.env`, credentials, private keys, production data, logs, cache contents, or uploaded user files.
5. Run `php tests/run.php` and lint changed PHP files. Run MySQL integration tests when database behavior changes and document when infrastructure prevents them.
6. State clearly which checks were run and which were not.

## Security and performance claims

Do not describe a change as secure, production-ready, or faster without evidence. Include benchmark environment and methodology for performance claims. Security changes should explain threat assumptions, failure behavior, and remaining limitations.

## Development conventions

- Target PHP 8.3+ and follow the existing `Forge\\` / `App\\` namespace structure.
- Prefer prepared statements and parameter binding for data values.
- Treat request data as untrusted; validate at boundaries and enforce authorization at every protected operation.
- Keep `APP_URL` as the single source of truth for public URL and base-path behavior.
