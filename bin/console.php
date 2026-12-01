<?php

declare(strict_types=1);

use App\Console\ConsoleApplication;

// Punkt wejścia CLI dla zadań cyklicznych: php bin/console.php cron:udt-reminders

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

/** @var \App\Core\Container $container */
$container = require dirname(__DIR__) . '/config/bootstrap.php';

exit($container->get(ConsoleApplication::class)->run($argv));
