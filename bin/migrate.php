<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';
Forge\Support\Env::load(dirname(__DIR__).'/.env');
$db=new Forge\Database\Database(require dirname(__DIR__).'/config/database.php');
$files=glob(dirname(__DIR__).'/database/migrations/*.sql') ?: [];
foreach($files as $file) { $sql=file_get_contents($file); foreach(array_filter(array_map('trim',explode(';',$sql))) as $statement) $db->run($statement); echo 'Applied: '.basename($file).PHP_EOL; }
