<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Kernel;

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

$kernel = new Kernel($projectRoot);
$response = $kernel->handle(Request::fromGlobals());
$response->send();
