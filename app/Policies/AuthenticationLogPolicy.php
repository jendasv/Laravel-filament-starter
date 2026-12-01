<?php

declare(strict_types=1);

namespace App\Policies;

class AuthenticationLogPolicy extends ReadOnlyResourcePolicy
{
    protected function resource(): string
    {
        return 'authentication_log';
    }
}
