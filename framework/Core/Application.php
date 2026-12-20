<?php
declare(strict_types=1);
namespace Forge\Core;
use Forge\Support\Env;
use Forge\Database\Database;
use Forge\Security\{Security,Jwt,Validator,RateLimiter,RefreshTokens,Authentication,PasswordReset,Totp,SessionManager,JwtRevocation};
use Throwable;
final class Application {
    public Container $container; public Router $router;
    public function __construct(private string $root) {
        Env::load($root.'/.env');
        ProductionConfig::assertValid();
        date_default_timezone_set((string)Env::get('APP_TIMEZONE','UTC'));
        $this->container=new Container(); $this->router=new Router(); $GLOBALS['forge_app']=$this;
        $this->container->instance(self::class,$this);
        $this->container->set(Database::class,fn()=>new Database(require $root.'/config/database.php'));
        $this->container->set(Jwt::class,fn()=>new Jwt());
        $this->container->set(Validator::class,fn()=>new Validator());
        $this->container->set(RateLimiter::class,fn($c)=>new RateLimiter($c->get(Database::class)));
        $this->container->set(RefreshTokens::class,fn($c)=>new RefreshTokens($c->get(Database::class)));
        $this->container->set(PasswordReset::class,fn($c)=>new PasswordReset($c->get(Database::class)));
        $this->container->set(Totp::class,fn()=>new Totp());
        $this->container->set(SessionManager::class,fn($c)=>new SessionManager($c->get(Database::class)));
        $this->container->set(JwtRevocation::class,fn($c)=>new JwtRevocation($c->get(Database::class)));
        $this->container->set(Authentication::class,fn($c)=>new Authentication($c->get(Database::class),$c->get(Jwt::class),$c->get(RefreshTokens::class),$c->get(SessionManager::class)));
        $this->container->set(Router::class,fn()=>$this->router);
        $router=$this->router;
        require $root.'/routes/web.php';
    }
    public function run(): void {
        $started=hrtime(true); Security::headers();
        try {
            $request=Request::capture();
            $response=$this->router->dispatch($request,$this->container);
            if((bool)Env::get('APP_DEBUG',false)) {
                $elapsed=(hrtime(true)-$started)/1_000_000;
                $db=$this->container->get(Database::class)->queryStats();
                $response=$response->withHeader('Server-Timing',sprintf('app;dur=%.2f, db;dur=%.2f',$elapsed,$db['time_ms']))
                    ->withHeader('X-Forge-DB-Queries',(string)$db['count']);
            }
            $response->send();
        }
        catch(\Forge\Security\InvalidHostException) {
            Response::json(['error'=>'invalid_host','message'=>'Request host is not allowed.'],400)->send();
        }
        catch(\Forge\Core\RequestTooLargeException) {
            Response::json(['error'=>'request_too_large'],413)->send();
        }
        catch(\InvalidArgumentException) {
            Response::json(['error'=>'invalid_request'],400)->send();
        }
        catch(Throwable $e) {
            $id=bin2hex(random_bytes(8)); error_log("[$id] Forge request failed: ".get_class($e));
            $debug=(bool)Env::get('APP_DEBUG',false);
            $message=$debug?$e->getMessage():'An unexpected error occurred.';
            Response::json(['error'=>'server_error','message'=>$message,'reference'=>$id],500)->send();
        }
    }
}
