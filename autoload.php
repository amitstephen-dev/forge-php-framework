<?php
declare(strict_types=1);
spl_autoload_register(static function(string $class): void {
    $prefixes=['Forge\\'=>__DIR__.'/framework/','App\\'=>__DIR__.'/app/'];
    foreach($prefixes as $prefix=>$dir) if(str_starts_with($class,$prefix)) {
        $file=$dir.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
        if(is_file($file)) require $file;
    }
});
require_once __DIR__.'/framework/helpers.php';
