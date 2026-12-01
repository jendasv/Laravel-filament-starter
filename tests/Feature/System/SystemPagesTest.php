<?php

declare(strict_types=1);

use App\Filament\Pages\Backups;
use App\Filament\Pages\Health;
use App\Jobs\RunBackup;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\Health\ResultStores\ResultStore;

use function Pest\Livewire\livewire;

it('shows system pages to super admins', function (string $page): void {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get($page::getUrl())
        ->assertOk();
})->with([Health::class, Backups::class]);

it('hides system pages from users without permission', function (string $page): void {
    $this->actingAs(User::factory()->withPermissions(['user.view_any'])->create())
        ->get($page::getUrl())
        ->assertForbidden();
})->with([Health::class, Backups::class]);

it('runs health checks from the admin', function (): void {
    $this->actingAs(User::factory()->withPermissions(['system.view_health'])->create());

    livewire(Health::class)
        ->callAction('refresh')
        ->assertNotified('Health checks finished');

    expect(app(ResultStore::class)->latestResults()?->storedCheckResults->pluck('name'))
        ->toContain('Database', 'Redis');
});

it('queues a backup from the admin', function (): void {
    Queue::fake();
    $this->actingAs(User::factory()->withPermissions(['system.view_backups'])->create());

    livewire(Backups::class)->callAction('runBackup');

    Queue::assertPushed(RunBackup::class);
});

it('protects the Horizon dashboard', function (): void {
    $this->get('/horizon')->assertForbidden();

    $this->actingAs(User::factory()->withPermissions(['user.view_any'])->create())
        ->get('/horizon')->assertForbidden();
});

it('opens the Horizon dashboard for permitted users', function (): void {
    $this->actingAs(User::factory()->withPermissions(['system.view_horizon'])->create())
        ->get('/horizon')->assertOk();
});

it('schedules maintenance tasks', function (): void {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('model:prune')
        ->expectsOutputToContain('activitylog:clean')
        ->expectsOutputToContain('health:check')
        ->expectsOutputToContain('backup:run')
        ->expectsOutputToContain('backup:monitor')
        ->assertSuccessful();
});
