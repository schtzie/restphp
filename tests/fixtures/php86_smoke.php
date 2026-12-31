<?php

declare(strict_types=1);

// Parse-safe version-gated wrapper for PHP 8.6 language smoke checks (TC-07).
// Syntax using partial function application (`?`) lives in php86_smoke_syntax.php so
// PHP 8.2-8.5 can lint and execute this entrypoint without a parse error.

if (PHP_VERSION_ID < 80600) {
    header('Content-Type: application/json');
    echo json_encode([
        'passed' => true,
        'skipped' => true,
        'reason' => 'Requires PHP >= 8.6',
        'php_version' => PHP_VERSION,
    ], JSON_THROW_ON_ERROR);
    return;
}

require __DIR__ . '/php86_smoke_syntax.php';
