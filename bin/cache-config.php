<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';
$root=dirname(__DIR__); Forge\Support\Env::load($root.'/.env');
if((string)Forge\Support\Env::get('APP_ENV','local')==='production' && (bool)Forge\Support\Env::get('APP_DEBUG',false)) { fwrite(STDERR,"Refusing to cache configuration while production debug is enabled.\n"); exit(1); }
$cachedPath=$root.'/storage/cache/config.php'; if(is_file($cachedPath)) unlink($cachedPath);
$config=['database'=>require $root.'/config/database.php','app'=>['name'=>Forge\Support\Env::get('APP_NAME','Forge'),'url'=>Forge\Support\Env::get('APP_URL',''),'timezone'=>Forge\Support\Env::get('APP_TIMEZONE','UTC')]];
$dir=$root.'/storage/cache'; if(!is_dir($dir)) mkdir($dir,0700,true); $tmp=$dir.'/config.php.tmp';
file_put_contents($tmp,"<?php\ndeclare(strict_types=1);\nreturn ".var_export($config,true).";\n",LOCK_EX); chmod($tmp,0600); rename($tmp,$dir.'/config.php'); echo "Configuration cache written. Remove storage/cache/config.php after changing environment values.\n";
