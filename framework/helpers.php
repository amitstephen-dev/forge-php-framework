<?php
declare(strict_types=1);
use Forge\Core\Container;
function app(?string $id=null): mixed {
    static $container=null;
    if($container===null) {
        $app=$GLOBALS['forge_app']??null;
        if(!$app instanceof Forge\Core\Application) throw new RuntimeException('Application container is not booted.');
        $container=$app->container;
    }
    return $id ? $container->get($id) : $container;
}


/** Generate an application-local URL using APP_URL as the single base URL. */
function url(string $path = ''): string {
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $path)) return $path;
    $basePath = parse_url((string)\Forge\Support\Env::get('APP_URL', ''), PHP_URL_PATH) ?: '';
    $basePath = rtrim($basePath, '/');
    $path = '/' . ltrim($path, '/');
    return $basePath . $path ?: '/';
}

/** Generate an asset URL beneath public/assets. */
function asset(string $path): string { return url('/assets/' . ltrim($path, '/')); }

/** Return the URL path configured by APP_URL. */
function app_base_path(): string {
    return rtrim((string)(parse_url((string)\Forge\Support\Env::get('APP_URL', ''), PHP_URL_PATH) ?: ''), '/');
}
