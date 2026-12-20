<?php
use Forge\Core\{Router,Request,Response};
use Forge\Security\{Security,CsrfMiddleware,ApiRateLimitMiddleware,AuthMiddleware,LoginRateLimitMiddleware};
use App\Controllers\DemoController;
use App\Controllers\AuthController;
/** @var Router $router */
$router->get('/',[DemoController::class,'home']);
$router->post('/auth/login',[AuthController::class,'login'],[LoginRateLimitMiddleware::class,CsrfMiddleware::class]);
$router->post('/auth/refresh',[AuthController::class,'refresh'],[ApiRateLimitMiddleware::class,CsrfMiddleware::class]);
$router->post('/auth/logout',[AuthController::class,'logout'],[ApiRateLimitMiddleware::class,CsrfMiddleware::class]);
$router->get('/auth/me',[AuthController::class,'me'],[AuthMiddleware::class]);
$router->get('/health',fn()=>Response::json(['status'=>'ok','framework'=>'Forge']));
$router->get('/csrf',fn()=>Response::json(['csrf'=>Security::csrfToken()]));
$router->post('/api/v1/echo',fn(Request $r)=>Response::json(['received'=>['name'=>Security::sanitizeText($r->input['name']??'',100)],'safe'=>true]),[ApiRateLimitMiddleware::class,CsrfMiddleware::class]);
$router->get('/api/v1/private',fn()=>Response::json(['user_id'=>$_SERVER['FORGE_USER_ID']??null]),[ApiRateLimitMiddleware::class,AuthMiddleware::class]);
$router->post('/demo/login', [DemoController::class,'login'],[CsrfMiddleware::class]);
$router->post('/demo/submit', [DemoController::class,'submit'],[CsrfMiddleware::class]);
