<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Support\Env;
use RuntimeException;
final class Jwt {
    private function b64(string $v): string { return rtrim(strtr(base64_encode($v),'+/','-_'),'='); }
    public function issue(array $claims,int $ttl=600): string {
        $keys=$this->keys(); $kid=(string)Env::get('JWT_ACTIVE_KID','legacy'); $key=$keys[$kid]??null; if(!is_string($key)||strlen($key)<32) throw new RuntimeException('Active JWT signing key is missing or too short.');
        $now=time(); $header=$this->b64(json_encode(['typ'=>'JWT','alg'=>'HS256','kid'=>$kid],JSON_THROW_ON_ERROR));
        $payload=$this->b64(json_encode(array_merge($claims,['iss'=>Env::get('JWT_ISSUER', Env::get('APP_URL')),'aud'=>Env::get('JWT_AUDIENCE'),'iat'=>$now,'nbf'=>$now,'exp'=>$now+max(1,min($ttl,86400)),'jti'=>(isset($claims['jti'])&&is_string($claims['jti'])&&$claims['jti']!==''?$claims['jti']:Security::randomToken(16))]), JSON_THROW_ON_ERROR));
        $sig=$this->b64(hash_hmac('sha256',"$header.$payload",$key,true));
        return "$header.$payload.$sig";
    }
    public function verify(string $token): array {
        if($token==='' || strlen($token)>16384) throw new RuntimeException('Invalid token.');
        $parts=explode('.',$token); if(count($parts)!==3) throw new RuntimeException('Invalid token.');
        [$h,$p,$s]=$parts; $head=json_decode($this->decode($h),true);
        if(!is_array($head)||($head['typ']??'')!=='JWT'||($head['alg']??'')!=='HS256') throw new RuntimeException('Unsupported JWT algorithm.');
        $kid=(string)($head['kid']??'legacy'); if($kid==='' || strlen($kid)>64 || preg_match('/^[A-Za-z0-9._-]+$/D',$kid)!==1) throw new RuntimeException('Invalid JWT key identifier.'); $key=$this->keys()[$kid]??null; if(!is_string($key)||strlen($key)<32) throw new RuntimeException('Unknown JWT signing key.');
        $expected=$this->b64(hash_hmac('sha256',"$h.$p",$key,true));
        if(!hash_equals($expected,$s)) throw new RuntimeException('Invalid token signature.');
        try { $claims=json_decode($this->decode($p),true,32,JSON_THROW_ON_ERROR); } catch (\Throwable) { throw new RuntimeException('Malformed token payload.'); }
        $now=time();
        if(!is_array($claims) || !is_string($claims['iss']??null) || $claims['iss']==='' || $claims['iss']!==Env::get('JWT_ISSUER', Env::get('APP_URL')) || !is_string($claims['aud']??null) || $claims['aud']==='' || $claims['aud']!==Env::get('JWT_AUDIENCE') || !is_string($claims['sub']??null) || $claims['sub']==='' || !is_int($claims['exp']??null) || !is_int($claims['nbf']??null) || !is_int($claims['iat']??null) || !is_string($claims['jti']??null) || $claims['jti']==='' || $claims['exp']<=$now || $claims['nbf']>$now+30 || $claims['iat']>$now+30 || $claims['iat']>$claims['exp'] || $claims['nbf']>$claims['exp']) throw new RuntimeException('Expired or invalid token.');
        return $claims;
    }
    private function keys(): array {
        $raw=(string)Env::get('JWT_KEYS','');
        if($raw!==''){ $keys=json_decode($raw,true); if(!is_array($keys) || $keys===[]) throw new RuntimeException('JWT_KEYS must be a non-empty JSON object.'); foreach($keys as $id=>$secret){if(!is_string($id)||preg_match('/^[A-Za-z0-9._-]{1,64}$/D',$id)!==1||!is_string($secret)||strlen($secret)<32) throw new RuntimeException('Each JWT key ID and secret must be valid; secrets need at least 32 characters.');} return $keys; }
        return ['legacy'=>(string)Env::get('APP_KEY','')];
    }
    private function decode(string $v): string { if($v==='' || preg_match('/^[A-Za-z0-9_-]+$/D',$v)!==1 || strlen($v)%4===1) throw new RuntimeException('Malformed token.'); $r=base64_decode(strtr($v,'-_','+/').str_repeat('=',(4-strlen($v)%4)%4),true); if($r===false || $this->b64($r)!==$v) throw new RuntimeException('Malformed token.'); return $r; }
}
