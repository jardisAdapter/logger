<?php

declare(strict_types=1);

// Request script for MultipleHandlersTest: runs under the built-in web server, which, like PHP-FPM,
// does not define STDOUT and STDERR.

use JardisAdapter\Logger\Handler\LogConsole;
use JardisAdapter\Logger\Handler\LogErrorLog;
use JardisAdapter\Logger\Handler\LogFile;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$factories = [
    'console' => static fn() => new LogConsole('info'),
    'errorlog' => static fn() => new LogErrorLog('info'),
    'file' => static fn() => new LogFile('info', (string) getenv('LOGGER_TEST_FILE')),
];

$result = ['constants' => defined('STDOUT') || defined('STDERR')];
foreach ($factories as $name => $create) {
    try {
        $handler = $create();
        $written = $handler('info', 'from ' . $name) !== null;
        unset($handler); // the destructor is part of the check
        $result[$name] = $written ? 'ok' : 'not written';
    } catch (\Throwable $e) {
        $result[$name] = $e->getMessage();
    }
}

header('Content-Type: application/json');
echo json_encode($result);
