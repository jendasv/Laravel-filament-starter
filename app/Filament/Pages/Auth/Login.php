<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Notifications\AccountLockedNotification;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Filament login with an additional per-account lockout.
 *
 * Filament already limits submissions per IP (5 / minute). This page also counts
 * failed attempts per e-mail address, so a distributed attack on one account
 * locks that account for a while, fires the Lockout event (authentication log)
 * and notifies the account owner once.
 */
class Login extends BaseLogin
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $key = $this->accountThrottleKey();

        if ($key !== null && RateLimiter::tooManyAttempts($key, $this->maxAccountAttempts())) {
            $this->getRateLimitedNotification(new TooManyRequestsException(
                static::class,
                'authenticate',
                (string) request()->ip(),
                RateLimiter::availableIn($key),
            ))?->send();

            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            if ($key !== null) {
                $this->recordFailedAttempt($key);
            }

            throw $exception;
        }

        if ($response !== null && $key !== null) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    private function recordFailedAttempt(string $key): void
    {
        RateLimiter::hit($key, (int) config('security.auth.account_lockout.decay_seconds'));

        // Exactly when the limit is reached: log it and tell the owner (only once per lockout).
        if (RateLimiter::attempts($key) !== $this->maxAccountAttempts()) {
            return;
        }

        request()->attributes->set('auth.email', $this->submittedEmail());
        event(new Lockout(request()));

        $user = User::query()->where('email', $this->submittedEmail())->first();
        $user?->notify(new AccountLockedNotification(
            minutes: (int) ceil(RateLimiter::availableIn($key) / 60),
        ));
    }

    private function accountThrottleKey(): ?string
    {
        $email = $this->submittedEmail();

        return $email === null ? null : 'login:account:'.hash('sha256', $email);
    }

    private function submittedEmail(): ?string
    {
        $email = $this->data['email'] ?? null;

        return is_string($email) && $email !== '' ? mb_strtolower(trim($email)) : null;
    }

    private function maxAccountAttempts(): int
    {
        return (int) config('security.auth.account_lockout.max_attempts');
    }
}
