<?php
declare(strict_types=1);
namespace Forge\Support;
final class Env {
    private static array $values = [];
    private static array $loaded = [];
    public static function load(string $file): void {
        $file = realpath($file) ?: $file;
        if (isset(self::$loaded[$file])) return;
        self::$loaded[$file] = true;
        if (!is_file($file) || !is_readable($file)) return;
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) return;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) $value = substr($value, 1, -1);
            self::$values[trim($key)] = $value;
        }
    }
    public static function get(string $key, mixed $default = null): mixed {
        $v = self::$values[$key] ?? $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($v === false || $v === null || $v === '') return $default;
        return match (strtolower((string)$v)) {'true'=>true,'false'=>false,'null'=>null,default=>$v};
    }
}
