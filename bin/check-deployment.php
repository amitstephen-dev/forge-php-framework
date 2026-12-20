<?php
declare(strict_types=1);
$root=dirname(__DIR__); $errors=[]; $warnings=[];
$env=$root.'/.env'; if(!is_file($env)) $warnings[]='.env is missing; copy .env.example and configure production secrets before deployment';
if(is_file($env)) { $v=[]; foreach(file($env,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[] as $line) if(str_contains($line,'=')&&!str_starts_with(trim($line),'#')) {[$k,$x]=explode('=',$line,2);$v[trim($k)]=trim(trim($x),"\\\"'");}
 if(($v['APP_ENV']??'')==='production' && filter_var($v['APP_DEBUG']??'true',FILTER_VALIDATE_BOOLEAN)) $errors[]='APP_DEBUG must be false in production';
 if(($v['APP_ENV']??'')==='production' && !filter_var($v['COOKIE_SECURE']??'false',FILTER_VALIDATE_BOOLEAN)) $errors[]='COOKIE_SECURE must be true in production';
 if(($v['APP_ENV']??'')==='production' && !str_starts_with(strtolower($v['APP_URL']??''),'https://')) $errors[]='APP_URL must use HTTPS in production';
 if(($v['APP_ENV']??'')==='production' && trim($v['APP_ALLOWED_HOSTS']??'')==='') $errors[]='APP_ALLOWED_HOSTS must be configured in production';
 if(($v['APP_ENV']??'')==='production' && filter_var($v['AUTH_RETURN_TOKENS']??'false',FILTER_VALIDATE_BOOLEAN)) $errors[]='AUTH_RETURN_TOKENS must be false for browser-cookie routes';
 if(($v['APP_ENV']??'')==='production' && trim($v['JWT_ISSUER']??'')==='') $errors[]='JWT_ISSUER must be explicitly configured';
 if(($v['APP_ENV']??'')==='production' && trim($v['JWT_AUDIENCE']??'')==='') $errors[]='JWT_AUDIENCE must be explicitly configured';
 if(strlen($v['APP_KEY']??'')<64 || str_contains($v['APP_KEY'],'replace-with')) $errors[]='APP_KEY must be a unique strong secret (at least 64 characters recommended)';
 if(($v['DB_USERNAME']??'root')==='root') $warnings[]='Use a dedicated least-privilege database account';
}
if(!is_file($root.'/.htaccess')) $errors[]='Root .htaccess is missing; private source directories may be exposed on Apache';
if(!is_file($root.'/public/.htaccess')) $warnings[]='Public rewrite rules are missing';
if(is_dir($root.'/storage') && is_writable($root.'/storage')) $warnings[]='Storage is writable by the PHP process; ensure it is not web-accessible';
foreach($errors as $e) echo "FAIL: $e\n"; foreach($warnings as $w) echo "WARN: $w\n"; if(!$errors) echo "PASS: basic deployment checks completed (manual web-server verification still required).\n"; exit($errors?1:0);
