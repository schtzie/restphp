<?php

declare(strict_types=1);

// Parse-safe version-gated wrapper for PHP 8.5 language smoke checks (TC-07).
// Syntax using `|>` and `clone($obj, [...])` lives in php85_smoke_syntax.php so
// PHP 8.2-8.4 can lint and execute this entrypoint without a parse error.

if (PHP_VERSION_ID < 80500) {
    header('Content-Type: application/json');
    echo json_encode([
        'passed' => true,
        'skipped' => true,
        'reason' => 'Requires PHP >= 8.5',
        'php_version' => PHP_VERSION,
    ], JSON_THROW_ON_ERROR);
    return;
}

require __DIR__ . '/php85_smoke_syntax.php';
