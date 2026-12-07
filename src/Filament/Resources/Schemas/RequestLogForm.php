<?php

namespace Traineratwot\RequestLog\Filament\Resources\Schemas;

use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Casts\Json;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Filament\Actions\RequestLogExportActions;
use Traineratwot\RequestLog\Filament\Support\RequestLogDisplay;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogForm
{
    public static function configure(Schema $schema): Schema
    {
        /** @var RequestLog|null $record */
        $record = $schema->getRecord();
        $record?->loadBodies();
        $requestBody = $record?->getRequestBody();
        $requestQuery = $record?->getRequestQuery();
        $responseBody = $record?->getResponseBody();

        return $schema
            ->columns(1)
            ->schema([
                Section::make()
                    ->schema([
                        TextInput::make('url')
                            ->label(__('request-log::request-log.url'))
                            ->prefix(fn (?RequestLog $record): ?string => RequestLogDisplay::method($record))
                            ->prefixIcon(fn (?RequestLog $record): ?string => $record?->type?->getIcon())
                            ->prefixIconColor(fn (?RequestLog $record): ?string => $record?->type?->getColor())
                            ->suffixActions([
                                RequestLogExportActions::request(),
                                RequestLogExportActions::report(ReportFormat::Markdown),
                                RequestLogExportActions::report(ReportFormat::Bitrix),
                            ])
                            ->disabled(),
                    ]),
                Section::make()
                    ->columns(3)
                    ->schema([
                        TextInput::make('created_at')
                            ->label(__('request-log::request-log.created_at'))
                            ->formatStateUsing(fn (?RequestLog $record): ?string => $record?->created_at
                                ?->copy()
                                ->setTimezone(config('app.timezone'))
                                ->format('Y-m-d H:i:s'))
                            ->disabled(),
                        TextInput::make('time')
                            ->label(__('request-log::request-log.time'))
                            ->formatStateUsing(fn (?RequestLog $record): ?string => RequestLogDisplay::time($record?->time))
                            ->placeholder('—')
                            ->disabled(),
                        TextInput::make('status_code')
                            ->label(__('request-log::request-log.status_code'))
                            ->formatStateUsing(fn (?RequestLog $record): ?string => RequestLogDisplay::status($record))
                            ->prefixIcon(fn (?RequestLog $record): string => RequestLogDisplay::statusIcon($record))
                            ->prefixIconColor(fn (?RequestLog $record): string => RequestLogDisplay::statusColor($record))
                            ->disabled(),
                    ]),
                self::section('request', [
                    'request_head' => $record?->request_head,
                    'request_query' => $requestQuery,
                    'request_body' => $requestBody,
                ]),
                self::section('response', [
                    'response_head' => $record?->response_head,
                    'response_body' => $responseBody,
                ]),
            ]);
    }

    /**
     * Empty editors are hidden, so the remaining ones share the row.
     *
     * @param  array<string, mixed>  $values
     */
    private static function section(string $name, array $values): Section
    {
        $filled = array_filter($values, fn (mixed $value): bool => ! self::isEmpty($value));

        return Section::make(__("request-log::request-log.{$name}"))
            ->columns(['default' => 1, 'lg' => max(1, count($filled))])
            ->hidden($filled === [])
            ->schema(array_map(
                fn (string $field): CodeEditor => self::jsonEditor($field, $values[$field]),
                array_keys($filled),
            ));
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    private static function jsonEditor(string $field, mixed $value): CodeEditor
    {
        $editor = CodeEditor::make($field)
            ->label(__("request-log::request-log.{$field}"))
            ->wrap()
            ->disabled();

        if (is_array($value) || is_object($value)) {
            $editor
                ->language(Language::Json)
                ->formatStateUsing(fn (): string => Json::encode(
                    $value,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ));
        }

        return $editor;
    }
}
