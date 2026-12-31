<?php

declare(strict_types=1);

// Entrypoint for opcache.preload to verify real file-backed trait constant binding
// survives worker recycles (never uses eval(), so OPcache compiles & preloads directly).
$target = PHP_VERSION_ID >= 80300
    ? __DIR__ . '/opcache_preload_trait_typed.php'
    : __DIR__ . '/opcache_preload_trait_untyped.php';

if (function_exists('opcache_compile_file')) {
    opcache_compile_file($target);
}
require_once $target;
