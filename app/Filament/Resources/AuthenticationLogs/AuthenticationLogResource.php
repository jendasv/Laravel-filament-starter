<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuthenticationLogs;

use App\Filament\Resources\AuthenticationLogs\Pages\ListAuthenticationLogs;
use App\Filament\Resources\AuthenticationLogs\Pages\ViewAuthenticationLog;
use App\Filament\Resources\AuthenticationLogs\Schemas\AuthenticationLogInfolist;
use App\Filament\Resources\AuthenticationLogs\Tables\AuthenticationLogsTable;
use App\Models\AuthenticationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AuthenticationLogResource extends Resource
{
    protected static ?string $model = AuthenticationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static string|UnitEnum|null $navigationGroup = 'Logs';

    protected static ?string $navigationLabel = 'Sign-ins';

    protected static ?string $modelLabel = 'sign-in event';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return AuthenticationLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AuthenticationLogsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuthenticationLogs::route('/'),
            'view' => ViewAuthenticationLog::route('/{record}'),
        ];
    }
}
