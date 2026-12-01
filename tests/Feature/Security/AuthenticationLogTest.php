<?php

declare(strict_types=1);

use App\Enums\AuthenticationEvent;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\AuthenticationLogs\AuthenticationLogResource;
use App\Models\AuthenticationLog;
use App\Models\User;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->user = User::factory()->superAdmin()->create([
        'email' => 'admin@example.com',
        'password' => 'correct-password',
    ]);
});

it('logs successful logins and updates last_login_at', function (): void {
    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'correct-password'])
        ->call('authenticate');

    $log = AuthenticationLog::query()->sole();

    expect($log->event)->toBe(AuthenticationEvent::Login)
        ->and($log->user_id)->toBe($this->user->id)
        ->and($log->ip_address)->toBe('127.0.0.0')
        ->and($this->user->refresh()->last_login_at)->not->toBeNull();
});

it('logs failed logins with the attempted e-mail', function (): void {
    livewire(Login::class)
        ->fillForm(['email' => 'Nobody@Example.com', 'password' => 'wrong'])
        ->call('authenticate');

    $log = AuthenticationLog::query()->sole();

    expect($log->event)->toBe(AuthenticationEvent::Failed)
        ->and($log->user_id)->toBeNull()
        ->and($log->email)->toBe('nobody@example.com');
});

it('logs account lockouts', function (): void {
    config()->set('security.auth.account_lockout.max_attempts', 2);

    foreach (range(1, 2) as $ignored) {
        livewire(Login::class)
            ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong'])
            ->call('authenticate');
    }

    $lockout = AuthenticationLog::query()->where('event', AuthenticationEvent::Lockout)->sole();

    expect($lockout->user_id)->toBe($this->user->id);
});

it('stores no IP address when configured', function (): void {
    config()->set('security.authentication_log.ip_mode', 'none');

    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong'])
        ->call('authenticate');

    expect(AuthenticationLog::query()->sole()->ip_address)->toBeNull();
});

it('prunes old entries', function (): void {
    AuthenticationLog::query()->create(['event' => AuthenticationEvent::Login])->forceFill(['created_at' => now()->subDays(91)])->save();
    AuthenticationLog::query()->create(['event' => AuthenticationEvent::Login]);

    $this->artisan('model:prune', ['--model' => AuthenticationLog::class])->assertSuccessful();

    expect(AuthenticationLog::query()->count())->toBe(1);
});

it('is visible to authorized users only and read-only even for super admins', function (): void {
    $log = AuthenticationLog::query()->create(['event' => AuthenticationEvent::Login, 'user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(AuthenticationLogResource::getUrl('index'))->assertOk();
    $this->get(AuthenticationLogResource::getUrl('view', ['record' => $log]))->assertOk();

    expect($this->user->can('create', AuthenticationLog::class))->toBeFalse()
        ->and($this->user->can('delete', $log))->toBeFalse();
});

it('hides the authentication log from users without permission', function (): void {
    $this->actingAs(User::factory()->withPermissions(['user.view_any'])->create())
        ->get(AuthenticationLogResource::getUrl('index'))->assertForbidden();
});
