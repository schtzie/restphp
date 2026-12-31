<?php

declare(strict_types=1);

// Static typed trait constant (PHP 8.3+; exercises PHP 8.6 OPcache trait constant binding).
trait RestPhpPreloadTrait
{
    public const string LABEL = 'preload-trait-ok';
}

final class RestPhpPreloadSubject
{
    use RestPhpPreloadTrait;
}
