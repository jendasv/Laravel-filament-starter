<?php

declare(strict_types=1);

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Notifications\AccountLockedNotification;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->superAdmin()->create([
        'email' => 'admin@example.com',
        'password' => 'correct-password',
    ]);
});

it('logs in with valid credentials', function (): void {
    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'correct-password'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($this->admin);
});

it('rejects invalid credentials', function (): void {
    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('rejects inactive users', function (): void {
    $this->admin->update(['is_active' => false]);

    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'correct-password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('throttles login attempts per IP', function (): void {
    $component = livewire(Login::class);

    foreach (range(1, 5) as $attempt) {
        $component->fillForm(['email' => "user{$attempt}@example.com", 'password' => 'wrong'])
            ->call('authenticate');
    }

    // The 6th attempt is blocked even with the correct password.
    $component->fillForm(['email' => 'admin@example.com', 'password' => 'correct-password'])
        ->call('authenticate')
        ->assertNotified();

    $this->assertGuest();
});

it('locks the account after repeated failures and notifies the owner once', function (): void {
    config()->set('security.auth.account_lockout.max_attempts', 3);
    Event::fake([Lockout::class]);
    Notification::fake();

    foreach (range(1, 3) as $ignored) {
        livewire(Login::class)
            ->fillForm(['email' => 'ADMIN@example.com', 'password' => 'wrong'])
            ->call('authenticate');
    }

    livewire(Login::class)
        ->fillForm(['email' => 'admin@example.com', 'password' => 'correct-password'])
        ->call('authenticate')
        ->assertNotified();

    $this->assertGuest();
    Event::assertDispatchedTimes(Lockout::class, 1);
    Notification::assertSentToTimes($this->admin, AccountLockedNotification::class, 1);
});
