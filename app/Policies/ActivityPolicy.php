<?php

declare(strict_types=1);

namespace App\Policies;

class ActivityPolicy extends ReadOnlyResourcePolicy
{
    protected function resource(): string
    {
        return 'activity';
    }
}
