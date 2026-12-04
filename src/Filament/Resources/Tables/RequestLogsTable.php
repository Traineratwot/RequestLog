<?php

namespace Traineratwot\RequestLog\Filament\Resources\Tables;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Traineratwot\RequestLog\Enums\RequestMethod;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Filament\Actions\RequestLogExportActions;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogsTable
{
    public static function table(Table $table): Table
    {
        return $table
            ->poll(config('request-log.filament.poll', '30s'))
            ->defaultSort('id', 'desc')
            ->paginated(config('request-log.filament.pagination', [10, 25, 50, 'all']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('request-log::request-log.created_at'))
                    ->dateTime()
                    ->description(fn (?RequestLog $record): string => $record?->created_at?->diffForHumans() ?? '-')
                    ->toggleable(),
                TextColumn::make('type')
                    ->label(__('request-log::request-log.type'))
                    ->badge()
                    ->formatStateUsing(fn (?RequestType $state): ?string => $state?->getLabel())
                    ->color(fn (?RequestType $state): ?string => $state?->getColor())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('method')
                    ->label(__('request-log::request-log.method'))
                    ->badge()
                    ->color(fn (?RequestMethod $state): ?string => $state?->getColor())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('url')
                    ->label(__('request-log::request-log.url'))
                    ->limit(50)
                    ->copyable()
                    ->tooltip(fn (?RequestLog $record): ?string => $record?->url)
                    ->copyableState(fn (?RequestLog $record): ?string => $record?->url)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('time')
                    ->label(__('request-log::request-log.time'))
                    ->state(fn (?RequestLog $record): string => round($record?->time ?? 0, 3))
                    ->sortable()
                    ->color(fn (?RequestLog $record): string => match (true) {
                        ($record?->time ?? 0) <= 0 || $record?->time > 25 => 'danger',
                        $record?->time > 15 => 'warning',
                        $record?->time < 5 => 'success',
                        default => 'primary',
                    })
                    ->toggleable(),
                TextColumn::make('status_code')
                    ->label(__('request-log::request-log.status_code'))
                    ->badge()
                    ->sortable()
                    ->color(fn (?RequestLog $record): string => match (true) {
                        $record?->status_code >= 200 && $record?->status_code < 300 => 'success',
                        $record === null || $record->status_code <= 0 || $record->status_code > 399 => 'danger',
                        $record->status_code > 299 => 'warning',
                        default => 'primary',
                    })
                    ->copyable()
                    ->toggleable(),
                IconColumn::make('completed')
                    ->label(__('request-log::request-log.completed'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                self::textColumn('request_body'),
                self::textColumn('request_query'),
                self::textColumn('request_head'),
                self::textColumn('response_body'),
                self::textColumn('response_head'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('request-log::request-log.type'))
                    ->options(collect(RequestType::cases())->mapWithKeys(
                        fn (RequestType $type): array => [$type->value => $type->getLabel()],
                    )),
                SelectFilter::make('method')
                    ->label(__('request-log::request-log.method'))
                    ->options(array_combine(RequestMethod::values(), RequestMethod::values())),
                Filter::make('created_at')
                    ->schema([
                        DateTimePicker::make('from')->label(__('request-log::request-log.from')),
                        DateTimePicker::make('to')->label(__('request-log::request-log.to')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['from'] ?? null,
                            fn (Builder $query, string $from): Builder => $query->where('created_at', '>=', $from),
                        )
                        ->when(
                            $data['to'] ?? null,
                            fn (Builder $query, string $to): Builder => $query->where('created_at', '<=', $to),
                        ))
                    ->label(__('request-log::request-log.created_filter')),
                Filter::make('status_code')
                    ->schema([
                        TextInput::make('from')->label(__('request-log::request-log.from'))->integer(),
                        TextInput::make('to')->label(__('request-log::request-log.to'))->integer(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['from'] ?? null,
                            fn (Builder $query, string $from): Builder => $query->where('status_code', '>=', $from),
                        )
                        ->when(
                            $data['to'] ?? null,
                            fn (Builder $query, string $to): Builder => $query->where('status_code', '<=', $to),
                        ))
                    ->label(__('request-log::request-log.status_filter')),
                Filter::make('request')
                    ->schema([
                        TextInput::make('request')->label(__('request-log::request-log.request_search')),
                        TextInput::make('response')->label(__('request-log::request-log.response_search')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['request'] ?? null,
                            fn (Builder $query, string $text): Builder => $query->where('request_body', 'LIKE', '%'.$text.'%'),
                        )
                        ->when(
                            $data['response'] ?? null,
                            fn (Builder $query, string $text): Builder => $query->where('response_body', 'LIKE', '%'.$text.'%'),
                        )),
                TernaryFilter::make('completed')
                    ->label(__('request-log::request-log.completed')),
            ], FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ViewAction::make()
                    ->modalWidth(Width::ScreenExtraLarge)
                    ->iconButton(),
                RequestLogExportActions::request()
                    ->iconButton(),
                RequestLogExportActions::report(ReportFormat::Markdown)
                    ->iconButton(),
                RequestLogExportActions::report(ReportFormat::Bitrix)
                    ->iconButton(),
            ], RecordActionsPosition::BeforeCells);
    }

    private static function textColumn(string $field): TextColumn
    {
        return TextColumn::make($field)
            ->label(__("request-log::request-log.{$field}"))
            ->copyable()
            ->copyableState(fn (?RequestLog $record): ?string => self::copyableValue($record?->{$field}))
            ->state(fn (?RequestLog $record): ?string => self::copyableValue($record?->{$field}))
            ->limit(50)
            ->toggleable(isToggledHiddenByDefault: true);
    }

    private static function copyableValue(mixed $value): ?string
    {
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }

        return $value === null ? null : (string) $value;
    }
}
