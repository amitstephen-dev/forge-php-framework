<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Core\{Request,Response};
use Forge\Support\Env;

/** Tight login throttle keyed by both source IP and normalized account identifier. */
final class LoginRateLimitMiddleware
{
    public function __construct(private RateLimiter $limiter) {}
    public function handle(Request $request,callable $next): Response
    {
        $email=strtolower(trim((string)($request->input['email']??'')));
        $ipKey=Security::rateLimitKey('login-ip',$request->ip);
        $accountKey=Security::rateLimitKey('login-account',$email!==''?$email:'missing-account');
        $limit=max(3,min(20,(int)Env::get('LOGIN_RATE_LIMIT',8)));
        $window=max(60,min(900,(int)Env::get('LOGIN_RATE_WINDOW',300)));
        if(!$this->limiter->hit($ipKey,$limit,$window) || !$this->limiter->hit($accountKey,$limit,$window)) {
            return Response::json(['error'=>'rate_limited'],429)->withHeader('Retry-After',(string)$window);
        }
        return $next();
    }
}
