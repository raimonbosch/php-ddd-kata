<?php

declare(strict_types=1);

namespace App\Shared\Application;

abstract class ApplicationService
{
    public static function name(): string
    {
        $class = static::class;

        return substr(strrchr($class, '\\') ?: $class, 1);
    }
}