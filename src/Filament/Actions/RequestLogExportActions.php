<?php

namespace Fandeco\RequestLog\Filament\Actions;

use Fandeco\RequestLog\Export\ReportFormat;
use Fandeco\RequestLog\Export\RequestLogExporter;
use Fandeco\RequestLog\Models\RequestLog;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;

class RequestLogExportActions
{
    public static function request(): Action
    {
        return Action::make('export_request')
            ->label(__('request-log::request-log.get_request'))
            ->icon(Heroicon::CodeBracket)
            ->color('gray')
            ->modalHeading(__('request-log::request-log.request_export_title'))
            ->modalContent(fn (RequestLog $record) => view('request-log::export', [
                'content' => app(RequestLogExporter::class)->request($record),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('request-log::request-log.close'));
    }

    public static function reports(): ActionGroup
    {
        return ActionGroup::make([
            self::report(ReportFormat::Markdown),
            self::report(ReportFormat::Bitrix),
        ])
            ->label(__('request-log::request-log.get_report'))
            ->icon(Heroicon::DocumentText)
            ->color('gray')
            ->button();
    }

    private static function report(ReportFormat $format): Action
    {
        return Action::make("export_{$format->value}_report")
            ->label(__("request-log::request-log.report_formats.{$format->value}"))
            ->icon(Heroicon::DocumentText)
            ->modalHeading(__("request-log::request-log.report_formats.{$format->value}"))
            ->modalContent(fn (RequestLog $record) => view('request-log::export', [
                'content' => app(RequestLogExporter::class)->report($record, $format),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('request-log::request-log.close'));
    }
}
