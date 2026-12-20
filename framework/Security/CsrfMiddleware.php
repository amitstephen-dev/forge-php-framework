<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Core\{Request,Response};
use Forge\Support\Env;
final class CsrfMiddleware {
    public function handle(Request $request, callable $next): Response {
        $origin = $request->header('Origin');
        if ($origin !== null) {
            $configured = (string) Env::get('APP_URL', '');
            $originParts = parse_url($origin);
            $appParts = parse_url($configured);
            $key = static function ($parts): string {
                if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) return '';
                return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
            };
            $originKey = $key($originParts);
            $appKey = $key($appParts);
            if ($originKey === '' || $appKey === '' || !hash_equals($appKey, $originKey)) {
                return Response::json(['error' => 'origin_rejected'], 403);
            }
        }
        if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !Security::verifyCsrf($request)) {
            return $request->wantsJson() ? Response::json(['error' => 'csrf_failed'], 419) : Response::html('Request verification failed.', 419);
        }
        return $next();
    }
}
