<?php

declare(strict_types=1);

// PHP 8.5-only syntax fixture (contains `|>` pipe operator and `clone($obj, [...])`).
// Invoke via tests/fixtures/php85_smoke.php so PHP < 8.5 skips parsing this file cleanly.

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException('PHP 8.5 smoke assertion failed: ' . $message);
    }
};

// 1. Pipe operator (`|>`)
$slugify = static fn (string $value): string => str_replace(' ', '-', $value);
$piped = '  Hello RestPHP 8.5  ' |> trim(...) |> strtolower(...) |> $slugify;
$assert($piped === 'hello-restphp-8.5', 'pipe operator result mismatch: ' . $piped);

// 2. clone($obj, [...]) ("clone with") on a readonly object
final readonly class RestPhpSmokePoint
{
    public function __construct(
        public int $x,
        public int $y,
    ) {
    }

    public function withY(int $y): self
    {
        return clone($this, ['y' => $y]);
    }
}

$origin = new RestPhpSmokePoint(1, 2);
$moved = $origin->withY(10);
$assert($origin->x === 1 && $origin->y === 2, 'clone($obj, [...]) mutated original');
$assert($moved->x === 1 && $moved->y === 10, 'clone($obj, [...]) did not override property');

// 3. Built-in URI extension (guarded cleanly in case a build omits it)
$uriResult = null;
if (class_exists(\Uri\Rfc3986\Uri::class)) {
    $uri = new \Uri\Rfc3986\Uri('https://EXAMPLE.com/foo/./bar/../baz');
    $uriResult = [
        'host' => $uri->getHost(),
        'path' => $uri->getPath(),
    ];
    $assert($uriResult['host'] === 'example.com', 'URI host normalization mismatch');
    $assert($uriResult['path'] === '/foo/baz', 'URI path normalization mismatch');
}

// 4. array_first() and array_last()
$items = ['a' => 'first', 'b' => 'middle', 'c' => 'last'];
$assert(array_first($items) === 'first', 'array_first() mismatch');
$assert(array_last($items) === 'last', 'array_last() mismatch');
$assert(array_first([]) === null, 'array_first([]) should return null');
$assert(array_last([]) === null, 'array_last([]) should return null');

// 5. #[\NoDiscard] attribute
#[\NoDiscard('Check smoke token')]
function restphp_php85_nodiscard_token(): string
{
    return 'ok-8.5';
}

$token = restphp_php85_nodiscard_token();
$assert($token === 'ok-8.5', '#[\\NoDiscard] function return mismatch');
$ref = new ReflectionFunction('restphp_php85_nodiscard_token');
$hasNoDiscard = count($ref->getAttributes(\NoDiscard::class)) === 1;
$assert($hasNoDiscard, '#[\\NoDiscard] attribute not visible via Reflection');

header('Content-Type: application/json');
echo json_encode([
    'passed' => true,
    'skipped' => false,
    'php_version' => PHP_VERSION,
    'piped' => $piped,
    'cloned' => ['x' => $moved->x, 'y' => $moved->y],
    'uri' => $uriResult,
    'array_first' => array_first($items),
    'array_last' => array_last($items),
    'nodiscard' => $token,
    'nodiscard_attribute' => $hasNoDiscard,
], JSON_THROW_ON_ERROR);
