<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthenticationLogs\Pages;

use App\Filament\Resources\AuthenticationLogs\AuthenticationLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAuthenticationLog extends ViewRecord
{
    protected static string $resource = AuthenticationLogResource::class;
}
