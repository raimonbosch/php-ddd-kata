<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

enum DistributionChannel: string
{
    case Public = 'public';
    case Private = 'private';
    case Partner = 'partner';

    public function isPublic(): bool
    {
        return $this === self::Public;
    }
}
