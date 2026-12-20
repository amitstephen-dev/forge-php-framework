<?php
declare(strict_types=1);
namespace Forge\Api;
use Forge\Core\Response;
final class ApiResponse {
    public static function success(mixed $data=null,int $status=200,array $meta=[]): Response { return Response::json(['success'=>true,'data'=>$data,'meta'=>$meta],$status); }
    public static function error(string $code,string $message,int $status=400,array $details=[]): Response { return Response::json(['success'=>false,'error'=>['code'=>$code,'message'=>$message,'details'=>$details]],$status); }
}
