<?php

namespace Traineratwot\RequestLog\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Traineratwot\RequestLog\Filament\Resources\Pages\ListRequestLogs;
use Traineratwot\RequestLog\Filament\Resources\Schemas\RequestLogForm;
use Traineratwot\RequestLog\Filament\Resources\Tables\RequestLogsTable;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogResource extends Resource
{
    protected static ?string $model = RequestLog::class;

    protected static ?string $slug = 'dev/request-logs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentArrowUp;

    // Title case breaks non-English labels ("Логи Запросов").
    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModel(): string
    {
        return config('request-log.model', RequestLog::class);
    }

    public static function getPluralModelLabel(): string
    {
        return __('request-log::request-log.plural_label');
    }

    public static function getModelLabel(): string
    {
        return __('request-log::request-log.label');
    }

    public static function getNavigationGroup(): ?string
    {
        $group = config('request-log.filament.navigation_group', 'Metrics');

        if (! $group) {
            return null;
        }

        return $group === 'Metrics' ? __('request-log::request-log.navigation_group') : __($group);
    }

    public static function getNavigationSort(): ?int
    {
        return config('request-log.filament.navigation_sort', 5000);
    }

    public static function form(Schema $schema): Schema
    {
        return RequestLogForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RequestLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RequestLogsTable::table($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRequestLogs::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}
