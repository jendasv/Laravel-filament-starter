<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthenticationLogs\Tables;

use App\Enums\AuthenticationEvent;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuthenticationLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('event')
                    ->badge(),
                TextColumn::make('email')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->placeholder('Unknown user'),
                TextColumn::make('ip_address')
                    ->label('IP address')
                    ->placeholder('Not stored')
                    ->toggleable(),
                TextColumn::make('user_agent')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('event')
                    ->options(AuthenticationEvent::class)
                    ->multiple(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
