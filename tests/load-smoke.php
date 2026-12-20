<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';
$n=max(100,(int)($argv[1]??10000)); $r=new Forge\Core\Router(); $c=new Forge\Core\Container();
$r->get('/items/{id}',fn($req,$id)=>Forge\Core\Response::json(['id'=>$id]));
$q=new Forge\Core\Request('GET','/items/123',[],[],[],'127.0.0.1','','');
for($i=0;$i<100;$i++) $r->dispatch($q,$c);
$start=hrtime(true); for($i=0;$i<$n;$i++) $r->dispatch($q,$c); $seconds=(hrtime(true)-$start)/1e9;
printf("dispatches=%d seconds=%.4f requests_per_second=%.0f peak_memory_mb=%.2f\n",$n,$seconds,$n/max($seconds,0.000001),memory_get_peak_usage(true)/1048576);
