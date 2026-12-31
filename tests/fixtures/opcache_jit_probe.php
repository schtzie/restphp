<?php

declare(strict_types=1);

$status = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
$opcacheEnabled = is_array($status) && !empty($status['opcache_enabled']);
$jit = is_array($status) && isset($status['jit']) && is_array($status['jit']) ? $status['jit'] : [];
$jitEnabled = !empty($jit['enabled']);
$jitBufferSize = $jit['buffer_size'] ?? 0;

if (!class_exists('RestPhpPreloadSubject', false)) {
    $target = PHP_VERSION_ID >= 80300
        ? __DIR__ . '/opcache_preload_trait_typed.php'
        : __DIR__ . '/opcache_preload_trait_untyped.php';
    require_once $target;
}

header('Content-Type: application/json');
echo json_encode([
    'php_version' => PHP_VERSION,
    'php_zts' => PHP_ZTS,
    'opcache_available' => function_exists('opcache_get_status'),
    'opcache_status_is_array' => is_array($status),
    'opcache_enabled' => $opcacheEnabled,
    'jit_enabled' => $jitEnabled,
    'jit_buffer_size' => $jitBufferSize,
    'jit_raw' => $jit,
    'trait_constant' => RestPhpPreloadSubject::LABEL,
    'preloaded' => class_exists('RestPhpPreloadSubject', false),
    'passed' => $opcacheEnabled && RestPhpPreloadSubject::LABEL === 'preload-trait-ok',
], JSON_THROW_ON_ERROR);
