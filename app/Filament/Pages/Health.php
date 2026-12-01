<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Spatie\Health\ResultStores\ResultStore;
use Spatie\Health\ResultStores\StoredCheckResults\StoredCheckResult;
use UnitEnum;

/**
 * Latest results of spatie/laravel-health checks (run every minute by the scheduler).
 */
class Health extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('system.view_health');
    }

    public function content(Schema $schema): Schema
    {
        $results = app(ResultStore::class)->latestResults();

        if ($results === null) {
            return $schema->components([
                Section::make()->schema([
                    Text::make('No results yet. Checks run every minute via the scheduler, or use “Run checks now”.'),
                ]),
            ]);
        }

        return $schema->components([
            Text::make('Last run: '.Carbon::instance($results->finishedAt)->diffForHumans()),
            Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                ->schema($results->storedCheckResults
                    ->map(fn (StoredCheckResult $result): Section => $this->resultSection($result))
                    ->all()),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Run checks now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    Artisan::call('health:check', ['--no-notification' => true]);

                    Notification::make()->title('Health checks finished')->success()->send();
                }),
        ];
    }

    private function resultSection(StoredCheckResult $result): Section
    {
        $details = [Text::make($result->shortSummary !== '' ? $result->shortSummary : '—')];

        if ($result->status !== 'ok' && filled($result->notificationMessage)) {
            $details[] = Text::make((string) $result->notificationMessage)->color('gray');
        }

        return Section::make($result->label)
            ->compact()
            ->afterHeader([
                Text::make($result->status)->badge()->color(match ($result->status) {
                    'ok' => 'success',
                    'warning' => 'warning',
                    'skipped' => 'gray',
                    default => 'danger',
                }),
            ])
            ->schema($details);
    }
}
