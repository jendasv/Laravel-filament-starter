<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Jobs\RunBackup;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Lists backups on all configured disks (config/backup.php), runs and downloads them.
 */
class Backups extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('system.view_backups');
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->backups())
            ->columns([
                TextColumn::make('date')->dateTime(),
                TextColumn::make('disk')->badge(),
                TextColumn::make('size'),
                TextColumn::make('path')->color('gray'),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (array $record): ?StreamedResponse => $this->download($record['disk'], $record['path'])),
            ])
            ->emptyStateHeading('No backups yet')
            ->emptyStateDescription('Backups run daily at 01:30 via the scheduler.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runBackup')
                ->label('Run backup now')
                ->icon(Heroicon::OutlinedPlay)
                ->requiresConfirmation()
                ->modalDescription('The backup runs in the background (queue). Refresh this page in a minute.')
                ->action(function (): void {
                    RunBackup::dispatch();

                    Notification::make()->title('Backup queued')->success()->send();
                }),
        ];
    }

    /**
     * @return array<string, array{date: \Carbon\Carbon, disk: string, size: string, path: string}>
     */
    private function backups(): array
    {
        $records = [];

        foreach ($this->disks() as $disk) {
            $destination = BackupDestination::create($disk, (string) config('backup.backup.name'));

            /** @var Backup $backup */
            foreach ($destination->backups() as $backup) {
                $records[$disk.':'.$backup->path()] = [
                    'date' => $backup->date(),
                    'disk' => $disk,
                    'size' => Number::fileSize($backup->sizeInBytes()),
                    'path' => $backup->path(),
                ];
            }
        }

        uasort($records, fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $records;
    }

    private function download(string $disk, string $path): ?StreamedResponse
    {
        // Only files that are listed as backups can be downloaded.
        if (! in_array($disk, $this->disks(), true) || ! array_key_exists($disk.':'.$path, $this->backups())) {
            return null;
        }

        return BackupDestination::create($disk, (string) config('backup.backup.name'))
            ->disk()
            ->download($path);
    }

    /**
     * @return list<string>
     */
    private function disks(): array
    {
        /** @var list<string> */
        return config('backup.backup.destination.disks', []);
    }
}
