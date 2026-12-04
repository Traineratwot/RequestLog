<?php

namespace Traineratwot\RequestLog\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogExportActions
{
    public static function request(): Action
    {
        return Action::make('export_request')
            ->label(__('request-log::request-log.get_request'))
            ->icon(Heroicon::CodeBracket)
            ->color('gray')
            ->alpineClickHandler(fn (RequestLog $record): string => self::copyScript(
                app(RequestLogExporter::class)->request($record),
            ));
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

    public static function report(ReportFormat $format): Action
    {
        return Action::make("export_{$format->value}_report")
            ->label(__("request-log::request-log.report_formats.{$format->value}"))
            ->icon($format == ReportFormat::Markdown ? Heroicon::DocumentPlus : Heroicon::DocumentText)
            ->alpineClickHandler(fn (RequestLog $record): string => self::copyScript(
                app(RequestLogExporter::class)->report($record, $format),
            ));
    }

    private static function copyScript(string $content): string
    {
        $content = Js::from($content);
        $success = Js::from(__('request-log::request-log.copied'));
        $failure = Js::from(__('request-log::request-log.copy_failed'));

        return <<<JS
            (async () => {
                try {
                    await window.navigator.clipboard.writeText({$content})
                    new window.FilamentNotification().title({$success}).success().send()
                } catch (error) {
                    new window.FilamentNotification().title({$failure}).danger().send()
                }
            })()
            JS;
    }
}
