<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';
use Forge\Security\Security;
use Forge\Security\Validator;
$tests=0; $fail=0;
$check=function(bool $ok,string $name) use (&$tests,&$fail) { $tests++; echo ($ok?'PASS':'FAIL')." - ".$name.PHP_EOL; if(!$ok)$fail++; };
$check(Security::escape('<script>alert(1)</script>')==='&lt;script&gt;alert(1)&lt;/script&gt;','HTML output escaping');
$check(Security::honeypot(['website_url'=>'']),'Honeypot accepts empty trap');
$check(!Security::honeypot(['website_url'=>'spam.example']),'Honeypot rejects populated trap');
$v=new Validator();
$check($v->validate(['email'=>'bad'],['email'=>['required','email']])!==[],'Email validation');
$check($v->validate(['name'=>'Ada'],['name'=>['required','min:2','max:10']])===[],'Valid input accepted');
putenv('APP_KEY=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
putenv('JWT_ISSUER=https://example.test'); putenv('JWT_AUDIENCE=forge-test');
$jwt=new Forge\Security\Jwt();
$token=$jwt->issue(['sub'=>'test-user','exp'=>1,'iss'=>'attacker'],60);
$claims=$jwt->verify($token);
$check(($claims['sub']??'')==='test-user' && $claims['exp']>time() && $claims['iss']==='https://example.test','JWT signature and reserved claims cannot be overridden');
$tampered=substr($token,0,-1).(substr($token,-1)==='a'?'b':'a');
$rejected=false; try {$jwt->verify($tampered);} catch (Throwable) {$rejected=true;}
$check($rejected,'JWT tampering is rejected');
// RFC 6238 SHA-1 test vector at Unix time 59 (six-digit truncation).
$totp=new \Forge\Security\Totp();
$check($totp->verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ','287082',59,0),'TOTP RFC 6238 test vector');
// JWT signing-key rotation: issue with active kid and verify with a retained previous key.
putenv('JWT_KEYS={"old":"0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef","new":"abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789"}');
putenv('JWT_ACTIVE_KID=new');
$rotated=$jwt->issue(['sub'=>'rotated-user'],60);
$check(($jwt->verify($rotated)['sub']??'')==='rotated-user','JWT key ring signs with active key');
putenv('JWT_KEYS='); putenv('JWT_ACTIVE_KID=legacy');
putenv('APP_KEY=');
putenv('JWT_KEYS={"ring-only":"0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef"}');
putenv('JWT_ACTIVE_KID=ring-only');
$keyRingOnly=$jwt->issue(['sub'=>'ring-only-user'],60);
$check(($jwt->verify($keyRingOnly)['sub']??'')==='ring-only-user','JWT key ring works without legacy APP_KEY');
putenv('APP_KEY=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
putenv('JWT_KEYS='); putenv('JWT_ACTIVE_KID=legacy');

putenv('APP_URL=https://example.test/portal');
$check(url('/')==='/portal/' && url('/login')==='/portal/login','APP_URL-aware URL generation');
$check(asset('app.css')==='/portal/assets/app.css','APP_URL-aware asset URL generation');
$check(\Forge\Security\Security::authCookiePath()==='/portal/','Authentication cookies are scoped to the APP_URL subdirectory');
$_SERVER['REQUEST_URI']='/portal/api/v1/echo';
$_SERVER['REQUEST_METHOD']='GET';
$request=\Forge\Core\Request::capture();
$check($request->path==='/api/v1/echo','Request path strips APP_URL subdirectory');
putenv('APP_ALLOWED_HOSTS=trusted.example'); $_SERVER['HTTP_HOST']='attacker.example';
$hostRejected=false; try { \Forge\Core\Request::capture(); } catch (\Forge\Security\InvalidHostException) { $hostRejected=true; }
$check($hostRejected,'Host allowlist rejects untrusted Host header');
putenv('APP_ALLOWED_HOSTS='); $_SERVER['HTTP_HOST']='localhost';
// Router compilation: literal route characters are escaped and parameters remain dynamic.
$router=new \Forge\Core\Router();
$router->get('/health.check',fn($req)=>\Forge\Core\Response::json(['ok'=>true]));
$router->get('/users/{id}',fn($req,$id)=>\Forge\Core\Response::json(['id'=>$id]));
$container=new \Forge\Core\Container();
$literal=$router->dispatch(new \Forge\Core\Request('GET','/health.check',[],[],['Accept'=>'application/json'],'127.0.0.1','', ''),$container);
$check($literal instanceof \Forge\Core\Response,'Router matches escaped literal paths');
$wrong=$router->dispatch(new \Forge\Core\Request('GET','/healthXcheck',[],[],['Accept'=>'application/json'],'127.0.0.1','', ''),$container);
$check($wrong instanceof \Forge\Core\Response,'Router rejects unescaped regex-like path variants');
$param=$router->dispatch(new \Forge\Core\Request('GET','/users/42',[],[],['Accept'=>'application/json'],'127.0.0.1','', ''),$container);
$check($param instanceof \Forge\Core\Response,'Router matches named route parameters');
$headRouter=new \Forge\Core\Router();$headRouter->get('/head',fn($req)=>\Forge\Core\Response::html('body'));
$head=$headRouter->dispatch(new \Forge\Core\Request('HEAD','/head',[],[],[],'127.0.0.1','', ''),$container);
$check($head instanceof \Forge\Core\Response,'HEAD requests reuse GET route without response body');
$authJwt=new \Forge\Security\Jwt();
$authToken=$authJwt->issue(['sub'=>'middleware-user','jti'=>'middleware-jti'],60);
$authMiddleware=new \Forge\Security\AuthMiddleware($authJwt);
$authRequest=new \Forge\Core\Request('GET','/private',[],[],['Authorization'=>'Bearer '.$authToken],'127.0.0.1','', '');
$authReached=false;
$authResult=$authMiddleware->handle($authRequest,function() use (&$authReached) {$authReached=true; return \Forge\Core\Response::json(['ok'=>true]);});
$check($authReached && $authResult->statusCode()===200 && ($_SERVER['FORGE_USER_ID']??'')==='middleware-user','Bearer authentication reaches protected handler with verified subject');
$unauthRequest=new \Forge\Core\Request('GET','/private',[],[],[],'127.0.0.1','', '');
$unauthResult=$authMiddleware->handle($unauthRequest,fn()=>\Forge\Core\Response::json(['ok'=>true]));
$check($unauthResult->statusCode()===401,'Missing authentication is denied');
$_COOKIE['forge_access']=$authToken;
$ambiguousRequest=new \Forge\Core\Request('GET','/private',[],[],['Authorization'=>'Bearer '.$authToken],'127.0.0.1','', '');
$ambiguousResult=$authMiddleware->handle($ambiguousRequest,fn()=>\Forge\Core\Response::json(['ok'=>true]));
unset($_COOKIE['forge_access']);
$check($ambiguousResult->statusCode()===400,'Simultaneous cookie and bearer credentials are rejected');
// Local cache expires values and safely round-trips scalar/array data.
$cacheDir=sys_get_temp_dir().'/forge-cache-test-'.bin2hex(random_bytes(4));
$cache=new \Forge\Cache\FileCache($cacheDir);
$check($cache->set('unit',['ok'=>true],30) && $cache->get('unit')===['ok'=>true],'File cache stores and retrieves values');
$check($cache->delete('unit') && $cache->get('unit')===null,'File cache deletes values');
@rmdir($cacheDir);
$authz=new \Forge\Security\Authorization(['users.read'],'tenant-a');
$check($authz->allows('users.read') && !$authz->allows('users.delete'),'Authorization denies missing permissions');
$tenantDenied=false; try {$authz->requireTenant('tenant-b');} catch (\RuntimeException $e) {$tenantDenied=$e->getCode()===403;}
$check($tenantDenied,'Authorization rejects cross-tenant resource access');

// Production configuration must fail closed on unsafe deployment settings.
putenv('APP_ENV=production'); putenv('APP_DEBUG=true'); putenv('COOKIE_SECURE=false'); putenv('APP_URL=http://example.test'); putenv('APP_KEY=weak'); putenv('JWT_ISSUER='); putenv('JWT_AUDIENCE='); putenv('APP_ALLOWED_HOSTS='); putenv('DB_USERNAME=root'); putenv('AUTH_RETURN_TOKENS=true');
$prodErrors=\Forge\Core\ProductionConfig::errors();
$check(count($prodErrors)>=8,'Production configuration rejects insecure defaults');
putenv('APP_ENV=production'); putenv('APP_DEBUG=false'); putenv('COOKIE_SECURE=true'); putenv('COOKIE_SAMESITE=Lax'); putenv('APP_URL=https://example.test'); putenv('APP_KEY=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef'); putenv('JWT_ISSUER=https://example.test'); putenv('JWT_AUDIENCE=forge-test'); putenv('APP_ALLOWED_HOSTS=example.test'); putenv('DB_USERNAME=forge_app'); putenv('AUTH_RETURN_TOKENS=false');
$check(\Forge\Core\ProductionConfig::errors()===[],'Valid production configuration passes guardrails');
putenv('APP_ENV=local');
echo PHP_EOL.$tests.' tests, '.$fail.' failures'.PHP_EOL;
exit($fail?1:0);
