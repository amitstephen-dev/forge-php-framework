<?php
declare(strict_types=1);
namespace Forge\Core;
use RuntimeException;
final class Router {
    /** @var array<string, list<array{regex:string,handler:callable|array,middleware:array}>> */
    private array $routes=[];
    public function add(string $method,string $path,callable|array $handler,array $middleware=[]): void {
        $method=strtoupper($method);
        if (!preg_match('/^[A-Z]+$/',$method)) throw new RuntimeException('Invalid HTTP method.');
        $path='/'.trim($path,'/'); if ($path==='//') $path='/';
        $quoted=preg_quote($path,'#');
        $regex=preg_replace_callback('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/',static fn($m)=>'(?P<'.$m[1].'>[^/]+)',$quoted);
        $this->routes[$method][]=['regex'=>'#^'.$regex.'/?$#D','handler'=>$handler,'middleware'=>array_values($middleware)];
    }
    public function get(string $p,callable|array $h,array $m=[]):void{$this->add('GET',$p,$h,$m);}
    public function post(string $p,callable|array $h,array $m=[]):void{$this->add('POST',$p,$h,$m);}
    public function put(string $p,callable|array $h,array $m=[]):void{$this->add('PUT',$p,$h,$m);}
    public function patch(string $p,callable|array $h,array $m=[]):void{$this->add('PATCH',$p,$h,$m);}
    public function delete(string $p,callable|array $h,array $m=[]):void{$this->add('DELETE',$p,$h,$m);}
    public function options(string $p,callable|array $h,array $m=[]):void{$this->add('OPTIONS',$p,$h,$m);}
    public function dispatch(Request $request, Container $c): Response {
        $method=$request->method;
        $routes=$this->routes[$method] ?? ($method==='HEAD'?($this->routes['HEAD']??$this->routes['GET']??[]):[]);
        foreach($routes as $r) if(preg_match($r['regex'],$request->path,$matches)) {
            $params=array_filter($matches,'is_string',ARRAY_FILTER_USE_KEY);
            $next=function()use($r,$params,$request,$c){
                $h=$r['handler'];
                if(is_array($h)){ $obj=$c->get($h[0]); return $obj->{$h[1]}($request,...array_values($params)); }
                return $h($request,...array_values($params));
            };
            foreach(array_reverse($r['middleware']) as $mw){$down=$next;$next=fn()=>$c->get($mw)->handle($request,$down);}
            $response=$next();
            if(!$response instanceof Response) $response=Response::html((string)$response);
            return $method==='HEAD'?$response->withoutBody():$response;
        }
        return $request->wantsJson()?Response::json(['error'=>'not_found','message'=>'Route not found'],404):Response::html('<h1>404</h1><p>Page not found.</p>',404);
    }
}
