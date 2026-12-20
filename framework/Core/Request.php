<?php
declare(strict_types=1);
namespace Forge\Core;
final class Request {
    public function __construct(public readonly string $method, public readonly string $path, public readonly array $query, public readonly array $input, public readonly array $headers, public readonly string $ip, public readonly string $userAgent, public readonly string $rawBody) {}
    public static function capture(): self {
        self::assertAllowedHost();
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $basePath = rtrim((string)(parse_url((string)\Forge\Support\Env::get('APP_URL', ''), PHP_URL_PATH) ?: ''), '/');
        if ($basePath !== '' && ($uri === $basePath || str_starts_with($uri, $basePath . '/'))) {
            $uri = substr($uri, strlen($basePath)) ?: '/';
        }
        $maxBytes=max(1024,min(50*1024*1024,(int)\Forge\Support\Env::get('REQUEST_MAX_BYTES',1048576)));
        $contentLength=(int)($_SERVER['CONTENT_LENGTH']??0);
        if($contentLength>$maxBytes) throw new \Forge\Core\RequestTooLargeException('Request body exceeds configured limit.');
        $raw = file_get_contents('php://input', false, null, 0, $maxBytes+1) ?: '';
        if(strlen($raw)>$maxBytes) throw new \Forge\Core\RequestTooLargeException('Request body exceeds configured limit.');
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = $_POST;
        if (str_contains(strtolower($type), 'application/json')) {
            try { $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new \InvalidArgumentException('Malformed JSON request body.'); }
            if (!is_array($decoded)) throw new \InvalidArgumentException('JSON request body must be an object or array.');
            $input = $decoded;
        }
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        if(!is_array($headers)) $headers=[];
        if(isset($_SERVER['HTTP_AUTHORIZATION']) && !isset($headers['Authorization'])) $headers['Authorization']=$_SERVER['HTTP_AUTHORIZATION'];
        $remote=$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; $ip=$remote;
        $trusted=array_filter(array_map('trim',explode(',',(string)\Forge\Support\Env::get('TRUSTED_PROXIES',''))));
        if(in_array($remote,$trusted,true)){ $forwarded=(string)($_SERVER['HTTP_X_FORWARDED_FOR']??''); $chain=array_map('trim',explode(',',$forwarded)); $chain[]=$remote; for($i=count($chain)-1;$i>=0;$i--){$candidate=$chain[$i];if(!filter_var($candidate,FILTER_VALIDATE_IP))continue;if(in_array($candidate,$trusted,true))continue;$ip=$candidate;break;} }
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), rtrim($uri, '/') ?: '/', $_GET, $input, $headers, $ip, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500), $raw);
    }
    private static function assertAllowedHost(): void {
        $allowed=array_filter(array_map('trim',explode(',',(string)\Forge\Support\Env::get('APP_ALLOWED_HOSTS',''))));
        if(!$allowed)return; $host=strtolower(rtrim((string)($_SERVER['HTTP_HOST']??''),'.')); $host=preg_replace('/:\d+$/','',$host);
        foreach($allowed as $candidate){$candidate=strtolower(trim($candidate));if($host===$candidate)return;}
        throw new \Forge\Security\InvalidHostException('Unrecognized request host.');
    }
    public function wantsJson(): bool { return str_contains(strtolower((string)($this->headers['Accept'] ?? '')), 'application/json') || str_starts_with($this->path, '/api/'); }
    public function header(string $name, ?string $default = null): ?string { foreach ($this->headers as $k=>$v) if (strcasecmp($k,$name)===0) return (string)$v; return $default; }
}
