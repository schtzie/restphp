<?php

declare(strict_types=1);

// PHP 8.6-only syntax fixture (contains partial function application `?` placeholder).
// Invoke via tests/fixtures/php86_smoke.php so PHP < 8.6 skips parsing this file cleanly.

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException('PHP 8.6 smoke assertion failed: ' . $message);
    }
};

// 1. clamp()
$clampedIn = clamp(42, min: 0, max: 100);
$clampedLow = clamp(-5, min: 0, max: 100);
$clampedHigh = clamp(150, min: 0, max: 100);
$assert($clampedIn === 42, 'clamp() in-range mismatch');
$assert($clampedLow === 0, 'clamp() min bound mismatch');
$assert($clampedHigh === 100, 'clamp() max bound mismatch');

// 2. Partial function application (`?`)
$makeSlug = str_replace(' ', '-', ?);
$pfaSlug = $makeSlug('Hello PHP 8.6');
$assert($pfaSlug === 'Hello-PHP-8.6', 'partial function application mismatch: ' . $pfaSlug);
$pfaMapped = array_map(strtolower(?), ['RestPHP', 'PHP86']);
$assert($pfaMapped === ['restphp', 'php86'], 'partial function application with array_map mismatch');

// 3. SortDirection enum
$assert(enum_exists(SortDirection::class), 'SortDirection enum missing');
$sortLabel = static fn (SortDirection $dir): string => match ($dir) {
    SortDirection::Ascending => 'ASC',
    SortDirection::Descending => 'DESC',
};
$assert($sortLabel(SortDirection::Ascending) === 'ASC', 'SortDirection::Ascending mismatch');
$assert($sortLabel(SortDirection::Descending) === 'DESC', 'SortDirection::Descending mismatch');

header('Content-Type: application/json');
echo json_encode([
    'passed' => true,
    'skipped' => false,
    'php_version' => PHP_VERSION,
    'clamp' => ['in' => $clampedIn, 'low' => $clampedLow, 'high' => $clampedHigh],
    'pfa' => ['slug' => $pfaSlug, 'mapped' => $pfaMapped],
    'sort_direction' => [
        $sortLabel(SortDirection::Ascending),
        $sortLabel(SortDirection::Descending),
    ],
], JSON_THROW_ON_ERROR);
