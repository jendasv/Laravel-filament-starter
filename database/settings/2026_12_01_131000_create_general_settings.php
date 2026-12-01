<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.site_name', config('app.name'));
        $this->migrator->add('general.contact_email', null);
        $this->migrator->add('general.announcement', null);
        $this->migrator->add('general.maintenance_notice', false);
    }
};
