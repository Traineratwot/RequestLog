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
use Traineratwot\RequestLog\Filament\Actions\RequestLogExportActions;
use Traineratwot\RequestLog\Filament\Support\RequestLogDisplay;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogsTable
{
    public static function table(Table $table): Table
    {
        return $table
            // The list never loads bodies; the view modal and export actions load them per record.
            ->modifyQueryUsing(fn (Builder $query, bool $isResolvingRecord = false): Builder => $isResolvingRecord
                ? $query
                : $query->withoutBodies())
            ->poll(config('request-log.filament.poll', '30s'))
            ->defaultSort('id', 'desc')
            ->paginated(config('request-log.filament.pagination', [10, 25, 50, 'all']))
            ->columns([
                TextColumn::make('method')
                    ->label(__('request-log::request-log.method'))
                    ->badge()
                    ->state(fn (?RequestLog $record): ?string => RequestLogDisplay::method($record))
                    ->color(fn (?RequestLog $record): string => RequestLogDisplay::methodColor($record))
                    ->icon(fn (?RequestLog $record): ?string => $record?->type?->getIcon())
                    ->tooltip(fn (?RequestLog $record): ?string => $record?->type?->getLabel())
                    ->toggleable(),
                TextColumn::make('type')
                    ->label(__('request-log::request-log.type'))
                    ->badge()
                    ->formatStateUsing(fn (?RequestType $state): ?string => $state?->getLabel())
                    ->color(fn (?RequestType $state): ?string => $state?->getColor())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_code')
                    ->label(__('request-log::request-log.status_code'))
                    ->badge()
                    ->state(fn (?RequestLog $record): ?string => RequestLogDisplay::status($record))
                    ->color(fn (?RequestLog $record): string => RequestLogDisplay::statusColor($record))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('url')
                    ->label(__('request-log::request-log.url'))
                    ->limit(60)
                    ->wrap()
                    ->copyable()
                    ->tooltip(fn (?RequestLog $record): ?string => $record?->url)
                    ->copyableState(fn (?RequestLog $record): ?string => $record?->url)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('time')
                    ->label(__('request-log::request-log.time'))
                    ->state(fn (?RequestLog $record): ?string => RequestLogDisplay::time($record?->time))
                    ->color(fn (?RequestLog $record): string => RequestLogDisplay::timeColor($record?->time))
                    ->placeholder('—')
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('request-log::request-log.created_at'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('completed')
                    ->label(__('request-log::request-log.completed'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                self::textColumn('request_query'),
                self::textColumn('request_head'),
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
                    ->modalHeading(fn (RequestLog $record): string => RequestLogDisplay::heading($record))
                    ->modalWidth(Width::ScreenExtraLarge)
                    ->iconButton(),
                RequestLogExportActions::request()
                    ->iconButton(),
                RequestLogExportActions::reports()
                    ->label(__('request-log::request-log.get_report'))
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
