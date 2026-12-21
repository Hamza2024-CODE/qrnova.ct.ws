<?php

declare(strict_types=1);

use App\Core\Autoloader;
use Tests\TestRunner;

$basePath = dirname(__DIR__);

require_once $basePath . '/app/Core/Autoloader.php';
require_once $basePath . '/app/Helpers/functions.php';
require_once $basePath . '/tests/TestRunner.php';

$autoloader = new Autoloader();
$autoloader->addNamespace('App', $basePath . '/app');
$autoloader->register();

$runner = new TestRunner();
$bootstrap = require $basePath . '/bootstrap/app.php';

$suites = [
    $basePath . '/tests/Unit/CoreFoundationTest.php',
    $basePath . '/tests/Integration/DatabaseAndStorageTest.php',
    $basePath . '/tests/Integration/FullPlatformTest.php',
    $basePath . '/tests/Security/SecurityControlsTest.php',
    $basePath . '/tests/Feature/HttpDispatchTest.php',
];

foreach ($suites as $suite) {
    echo "\n--- Running " . basename($suite) . " ---\n";
    $register = require $suite;
    $register($runner, $bootstrap, $basePath);
}

exit($runner->summary());
