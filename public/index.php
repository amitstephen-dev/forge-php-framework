<?php
declare(strict_types=1);
require dirname(__DIR__) . '/autoload.php';
$app = new Forge\Core\Application(dirname(__DIR__));
$app->run();
