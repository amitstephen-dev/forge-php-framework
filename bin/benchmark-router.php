<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';
use Forge\Core\{Container,Request,Router};
$iterations=max(1000,min(1000000,(int)($argv[1]??100000)));
$router=new Router();
for($i=0;$i<100;$i++) $router->get('/static/'.$i,static fn()=> 'ok');
$router->get('/users/{id}/profile',static fn($request,$id)=>$id);
$container=new Container();
$request=new Request('GET','/users/123/profile',[],[],[],'127.0.0.1','', '');
for($i=0;$i<1000;$i++) $router->dispatch($request,$container);
$start=hrtime(true);
for($i=0;$i<$iterations;$i++) $router->dispatch($request,$container);
$elapsed=(hrtime(true)-$start)/1_000_000_000;
printf("Forge router microbenchmark\nIterations: %d\nElapsed: %.4fs\nDispatches/sec: %.0f\nAverage: %.2f µs/dispatch\n",$iterations,$elapsed,$iterations/max($elapsed,0.000000001),($elapsed/$iterations)*1_000_000);
echo "Note: CLI microbenchmark only; not an HTTP/load or competitor benchmark.\n";
