<?php
declare(strict_types=1);
namespace Forge\Security;
final class Password {
    public static function hash(string $password): string {
        if(strlen($password)<12) throw new \InvalidArgumentException('Password must be at least 12 characters.');
        return password_hash($password,PASSWORD_DEFAULT);
    }
    public static function verify(string $password,string $hash): bool { return password_verify($password,$hash); }
    public static function needsRehash(string $hash): bool { return password_needs_rehash($hash,PASSWORD_DEFAULT); }
}
