<?php

declare(strict_types=1);

namespace App\Filament\Resources\Activities\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('description'),
                        TextEntry::make('created_at')->dateTime(),
                        TextEntry::make('log_name')->badge(),
                        TextEntry::make('event')->placeholder('—'),
                        TextEntry::make('subject_type')
                            ->label('Subject')
                            ->formatStateUsing(fn (Activity $record): string => class_basename((string) $record->subject_type).' #'.$record->subject_id)
                            ->placeholder('—'),
                        TextEntry::make('causer.name')->label('Changed by')->placeholder('System'),
                    ]),
                Section::make('Changes')
                    ->schema([
                        TextEntry::make('changes_json')
                            ->hiddenLabel()
                            ->state(fn (Activity $record): string => (string) json_encode(
                                array_filter([
                                    'changes' => $record->attribute_changes?->toArray(),
                                    'properties' => $record->properties?->toArray(),
                                ]),
                                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                            ))
                            ->fontFamily('mono')
                            ->extraAttributes(['class' => 'whitespace-pre-wrap']),
                    ]),
            ]);
    }
}
