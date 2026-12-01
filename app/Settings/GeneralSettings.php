<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Example settings group, editable in the admin (System → Settings).
 * Copy this class + a migration in database/settings for new groups.
 */
class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $contact_email;

    public ?string $announcement;

    public bool $maintenance_notice;

    public static function group(): string
    {
        return 'general';
    }
}
