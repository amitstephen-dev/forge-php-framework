<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Core\{Request,Response};
final class ApiRateLimitMiddleware {
    public function __construct(private RateLimiter $limiter) {}
    public function handle(Request $r,callable $next): Response {
        $key=Security::rateLimitKey('api',$r->ip.'|'.$r->path);
        if(!$this->limiter->hit($key,120,60)) return Response::json(['error'=>'rate_limited'],429);
        return $next();
    }
}
