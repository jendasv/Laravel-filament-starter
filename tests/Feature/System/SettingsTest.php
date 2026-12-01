<?php

declare(strict_types=1);

use App\Filament\Pages\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;

use function Pest\Livewire\livewire;

it('lets users with permission change settings', function (): void {
    $this->actingAs(User::factory()->withPermissions(['settings.manage'])->create());

    $this->get(ManageGeneralSettings::getUrl())->assertOk();

    livewire(ManageGeneralSettings::class)
        ->fillForm(['site_name' => 'My project', 'contact_email' => 'hello@example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(GeneralSettings::class)->site_name)->toBe('My project')
        ->and(app(GeneralSettings::class)->contact_email)->toBe('hello@example.com');
});

it('validates settings', function (): void {
    $this->actingAs(User::factory()->superAdmin()->create());

    livewire(ManageGeneralSettings::class)
        ->fillForm(['site_name' => '', 'contact_email' => 'not-an-email'])
        ->call('save')
        ->assertHasFormErrors(['site_name' => 'required', 'contact_email' => 'email']);
});

it('hides settings from users without permission', function (): void {
    $this->actingAs(User::factory()->withPermissions(['user.view_any'])->create())
        ->get(ManageGeneralSettings::getUrl())
        ->assertForbidden();
});
