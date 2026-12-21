<?php

declare(strict_types=1);

use App\Core\Request;

$bootstrap = require dirname(__DIR__) . '/bootstrap/app.php';
$app = $bootstrap();

$basePath = (string) $app->config()->get('app.base_path', '');
$request = Request::capture($basePath);
$response = $app->handle($request);
$response->send();
