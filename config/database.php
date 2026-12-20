<?php
use Forge\Support\Env;
$cached=dirname(__DIR__).'/storage/cache/config.php';
if(is_file($cached)) { $compiled=require $cached; if(isset($compiled['database']) && is_array($compiled['database'])) return $compiled['database']; }
return [
 'host'=>Env::get('DB_HOST','127.0.0.1'),'port'=>Env::get('DB_PORT','3306'),
 'database'=>Env::get('DB_DATABASE','forge_demo'),'username'=>Env::get('DB_USERNAME','root'),
 'password'=>Env::get('DB_PASSWORD',''),'charset'=>Env::get('DB_CHARSET','utf8mb4'),
 'persistent'=>(bool)Env::get('DB_PERSISTENT',false)
];
