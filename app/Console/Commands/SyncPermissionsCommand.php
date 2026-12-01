<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\SyncPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:sync')]
#[Description('Create permissions from config/access.php and remove stale ones')]
class SyncPermissionsCommand extends Command
{
    public function handle(SyncPermissions $sync): int
    {
        $result = $sync->handle();

        $this->components->info("Permissions synced: {$result['created']} created, {$result['deleted']} deleted.");

        return self::SUCCESS;
    }
}
