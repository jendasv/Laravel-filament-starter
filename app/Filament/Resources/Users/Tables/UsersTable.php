<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                IconColumn::make('mfa')
                    ->label('MFA')
                    ->state(fn (User $record): bool => $record->hasMfaEnabled())
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resetMfa')
                    ->label('Reset MFA')
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('The user will have to set up the authenticator app again on next sign-in.')
                    ->visible(fn (User $record): bool => $record->hasMfaEnabled())
                    ->authorize('resetMfa')
                    ->action(function (User $record): void {
                        $record->resetMfa();

                        Notification::make()->title('MFA has been reset')->success()->send();
                    }),
                DeleteAction::make(),
            ]);
    }
}
