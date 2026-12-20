<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Core\{Request,Response};
final class AuthMiddleware {
    public function __construct(private Jwt $jwt,private ?JwtRevocation $revocations=null,private ?SessionManager $sessions=null) {}
    public function handle(Request $r,callable $next): Response {
        $cookie=$_COOKIE['forge_access']??''; $header=$r->header('Authorization','');
        // Never accept a cookie and a bearer token simultaneously: avoid ambiguous credentials.
        $hasBearer=is_string($header)&&preg_match('/^Bearer\s+([^\s]+)$/i',trim($header),$m)===1;
        if($cookie!=='' && $hasBearer) return Response::json(['error'=>'ambiguous_credentials'],400);
        $token=$hasBearer?$m[1]:(string)$cookie;
        try { $claims=$this->jwt->verify($token); $subject=(string)($claims['sub']??''); $jti=(string)($claims['jti']??''); if($subject==='' || $jti==='' || !isset($claims['exp'])) throw new \RuntimeException('Missing required claims'); if($this->revocations && $this->revocations->isRevoked($jti)) throw new \RuntimeException('Revoked token'); $sid=(string)($claims['sid']??''); if($this->sessions && ($sid==='' || !$this->sessions->isActive($subject,$sid))) throw new \RuntimeException('Inactive session'); $_SERVER['FORGE_USER_ID']=$subject; $_SERVER['FORGE_JWT_CLAIMS']=$claims; }
        catch(\Throwable) { return Response::json(['error'=>'unauthorized'],401); }
        return $next();
    }
}
