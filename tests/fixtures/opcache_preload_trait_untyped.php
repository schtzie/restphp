<?php

declare(strict_types=1);

// Untyped trait constant fallback for PHP 8.2.
trait RestPhpPreloadTrait
{
    public const LABEL = 'preload-trait-ok';
}

final class RestPhpPreloadSubject
{
    use RestPhpPreloadTrait;
}
