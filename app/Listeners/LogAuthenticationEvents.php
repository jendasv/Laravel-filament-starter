<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\AuthenticationEvent;
use App\Models\AuthenticationLog;
use App\Models\User;
use App\Support\IpAddress;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;

/**
 * Writes authentication events to the authentication_logs table.
 * Registered through event discovery (handle* methods).
 */
class LogAuthenticationEvents
{
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }

        $this->record(AuthenticationEvent::Login, $event->user, $event->guard);
    }

    public function handleLogout(Logout $event): void
    {
        $this->record(AuthenticationEvent::Logout, $event->user, $event->guard);
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->record(AuthenticationEvent::Failed, $event->user, $event->guard, is_string($email) ? $email : null);
    }

    public function handleLockout(Lockout $event): void
    {
        $email = $event->request->attributes->get('auth.email') ?? $event->request->input('email');
        $email = is_string($email) ? $email : null;

        $user = $email === null ? null : User::query()->where('email', mb_strtolower($email))->first();

        $this->record(AuthenticationEvent::Lockout, $user, null, $email);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->record(AuthenticationEvent::PasswordReset, $event->user, null);
    }

    private function record(AuthenticationEvent $type, ?Authenticatable $user, ?string $guard, ?string $email = null): void
    {
        if (! config('security.authentication_log.enabled')) {
            return;
        }

        $request = request();

        AuthenticationLog::query()->create([
            'user_id' => $user instanceof User ? $user->id : null,
            'event' => $type,
            'email' => $user instanceof User ? $user->email : ($email === null ? null : Str::limit(mb_strtolower($email), 250, '')),
            'guard' => $guard,
            'ip_address' => IpAddress::forStorage($request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
