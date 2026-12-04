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
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogForm
{
    public static function configure(Schema $schema): Schema
    {
        /** @var RequestLog|null $record */
        $record = $schema->getRecord();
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
                            ->prefix(fn (?RequestLog $record): ?string => $record?->method?->getLabel())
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
                            ->disabled(),
                        TextInput::make('time')
                            ->label(__('request-log::request-log.time'))
                            ->suffix('s')
                            ->disabled(),
                        TextInput::make('status_code')
                            ->label(__('request-log::request-log.status_code'))
                            ->prefixIcon(fn (?RequestLog $record): string => match (true) {
                                $record?->status_code >= 200 && $record?->status_code < 300 => 'heroicon-o-check-circle',
                                default => 'heroicon-o-exclamation-circle',
                            })
                            ->prefixIconColor(fn (?RequestLog $record): string => match (true) {
                                $record?->status_code >= 200 && $record?->status_code < 300 => 'success',
                                $record === null || $record->status_code <= 0 || $record->status_code > 399 => 'danger',
                                $record->status_code > 299 => 'warning',
                                default => 'primary',
                            })
                            ->disabled(),
                    ]),
                Section::make(__('request-log::request-log.request'))
                    ->columns(3)
                    ->schema([
                        self::jsonEditor('request_head', $record?->request_head),
                        self::jsonEditor('request_query', $requestQuery),
                        self::jsonEditor('request_body', $requestBody),
                    ]),
                Section::make(__('request-log::request-log.response'))
                    ->columns(2)
                    ->schema([
                        self::jsonEditor('response_head', $record?->response_head),
                        self::jsonEditor('response_body', $responseBody),
                    ]),
            ]);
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
