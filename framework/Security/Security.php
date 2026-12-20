<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Core\Request;
use Forge\Core\Response;
use Forge\Support\Env;
final class Security {
    public static function escape(?string $value): string { return htmlspecialchars($value ?? '',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
    public static function randomToken(int $bytes=32): string { return bin2hex(random_bytes($bytes)); }
    private static function csrfCookieName(): string { return (bool)Env::get('COOKIE_SECURE',true) ? '__Host-forge_csrf' : 'forge_csrf'; }
    public static function csrfToken(): string {
        $name=self::csrfCookieName();
        if(empty($_COOKIE[$name])) { $t=self::randomToken(); self::cookie($name,$t, time()+7200, false, '/'); return $t; }
        return (string)$_COOKIE[$name];
    }
    public static function verifyCsrf(Request $r): bool {
        $cookie=$_COOKIE[self::csrfCookieName()]??''; $sent=$r->input['_csrf']??$r->header('X-CSRF-Token')??'';
        return is_string($cookie)&&is_string($sent)&&$cookie!==''&&hash_equals($cookie,$sent);
    }
    public static function setAuthCookies(string $access,string $refresh,int $accessTtl,int $refreshTtl): void {
        self::cookie('forge_access',$access,time()+max(60,$accessTtl),true,self::authCookiePath());
        self::cookie('forge_refresh',$refresh,time()+max(300,$refreshTtl),true,self::authCookiePath());
    }
    public static function clearAuthCookies(): void {
        self::cookie('forge_access','',time()-3600,true,self::authCookiePath());
        self::cookie('forge_refresh','',time()-3600,true,self::authCookiePath());
    }
    /** Scope authentication cookies to the APP_URL path for safe subfolder deployments. */
    public static function authCookiePath(): string {
        $path=parse_url((string)Env::get('APP_URL',''),PHP_URL_PATH);
        if(!is_string($path)||$path===''||$path==='/') return '/';
        return '/'.trim($path,'/').'/';
    }
    public static function cookie(string $name,string $value,int $expires,bool $httpOnly=true,string $path='/'): void {
        $secure=(bool)Env::get('COOKIE_SECURE', true);
        $sameSite=(string)Env::get('COOKIE_SAMESITE','Lax');
        if(!in_array($sameSite,['Lax','Strict','None'],true)) $sameSite='Lax';
        if($sameSite==='None' && !$secure) throw new \RuntimeException('SameSite=None requires Secure cookies.');
        setcookie($name,$value,['expires'=>$expires,'path'=>$path,'secure'=>$secure,'httponly'=>$httpOnly,'samesite'=>$sameSite]);
    }
    public static function headers(): void {
        header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-Frame-Options: DENY'); header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
        header('Cache-Control: no-store');
        if((bool)Env::get('COOKIE_SECURE',true)) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    public static function honeypot(array $input): bool { return trim((string)($input['website_url']??''))===''; }
    public static function validFormTiming(array $input,int $minimumSeconds=2): bool {
        $t=filter_var($input['_form_started']??null,FILTER_VALIDATE_INT);
        return $t!==false && $t <= time() && (time()-$t)>=$minimumSeconds && (time()-$t)<86400;
    }
    public static function rateLimitKey(string $scope,string $identity): string { return hash_hmac('sha256',$scope.'|'.$identity,(string)Env::get('APP_KEY','')); }
    public static function sanitizeText(mixed $v,int $max=5000): string { return substr(trim(strip_tags((string)$v)),0,$max); }
    public static function safeFilename(string $name): string { return bin2hex(random_bytes(16)).'.'.strtolower(pathinfo($name,PATHINFO_EXTENSION)); }
}
