<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AuthenticationEvent: string implements HasColor, HasLabel
{
    case Login = 'login';
    case Logout = 'logout';
    case Failed = 'failed';
    case Lockout = 'lockout';
    case PasswordReset = 'password_reset';

    public function getLabel(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::Failed => 'Failed login',
            self::Lockout => 'Lockout',
            self::PasswordReset => 'Password reset',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Login => 'success',
            self::Logout => 'gray',
            self::Failed => 'warning',
            self::Lockout => 'danger',
            self::PasswordReset => 'info',
        };
    }
}
