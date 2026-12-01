<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthenticationLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AuthenticationLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('event')->badge(),
                        TextEntry::make('created_at')->dateTime(),
                        TextEntry::make('user.name')->placeholder('Unknown user'),
                        TextEntry::make('email')->placeholder('—'),
                        TextEntry::make('ip_address')->label('IP address')->placeholder('Not stored'),
                        TextEntry::make('guard')->placeholder('—'),
                        TextEntry::make('user_agent')->columnSpanFull()->placeholder('—'),
                    ]),
            ]);
    }
}
