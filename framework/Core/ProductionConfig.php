<?php
declare(strict_types=1);
namespace Forge\Core;

use Forge\Support\Env;
use RuntimeException;

/** Fail-closed validation for settings that are unsafe in production. */
final class ProductionConfig
{
    /** @return list<string> */
    public static function errors(): array
    {
        if ((string) Env::get('APP_ENV', 'local') !== 'production') return [];
        $errors = [];
        if ((bool) Env::get('APP_DEBUG', false)) $errors[] = 'APP_DEBUG must be false.';
        if (!(bool) Env::get('COOKIE_SECURE', false)) $errors[] = 'COOKIE_SECURE must be true.';
        if ((string) Env::get('COOKIE_SAMESITE', 'Lax') === 'None' && !(bool) Env::get('COOKIE_SECURE', false)) $errors[] = 'SameSite=None requires Secure cookies.';

        $appUrl = (string) Env::get('APP_URL', '');
        $parts = parse_url($appUrl);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            $errors[] = 'APP_URL must be an absolute HTTPS URL.';
        }
        if (strlen((string) Env::get('APP_KEY', '')) < 64 || str_contains((string) Env::get('APP_KEY', ''), 'replace-with')) {
            $errors[] = 'APP_KEY must be a unique secret of at least 64 characters.';
        }
        if (trim((string) Env::get('JWT_ISSUER', '')) === '' || trim((string) Env::get('JWT_AUDIENCE', '')) === '') {
            $errors[] = 'JWT_ISSUER and JWT_AUDIENCE must be explicitly configured.';
        }
        if (trim((string) Env::get('APP_ALLOWED_HOSTS', '')) === '') {
            $errors[] = 'APP_ALLOWED_HOSTS must contain the exact production hostnames.';
        }
        if (strtolower((string) Env::get('DB_USERNAME', 'root')) === 'root') {
            $errors[] = 'DB_USERNAME must be a dedicated least-privilege account, not root.';
        }
        if ((bool) Env::get('AUTH_RETURN_TOKENS', false)) {
            $errors[] = 'AUTH_RETURN_TOKENS must be false for the browser-cookie authentication routes.';
        }
        $keys = (string) Env::get('JWT_KEYS', '');
        if ($keys !== '') {
            try { $decoded = json_decode($keys, true, 16, JSON_THROW_ON_ERROR); }
            catch (\Throwable) { $decoded = null; }
            if (!is_array($decoded) || $decoded === []) $errors[] = 'JWT_KEYS must be a non-empty JSON object.';
        }
        return $errors;
    }

    public static function assertValid(): void
    {
        $errors = self::errors();
        if ($errors !== []) throw new RuntimeException('Unsafe production configuration: ' . implode(' ', $errors));
    }
}
