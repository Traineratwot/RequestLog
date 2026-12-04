<?php

namespace Traineratwot\RequestLog\Export;

use Traineratwot\RequestLog\Export\Concerns\FormatsLogData;
use Traineratwot\RequestLog\Export\Contracts\ReportExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class BitrixReportExporter implements ReportExporter
{
    use FormatsLogData;

    public function export(RequestLog $requestLog): string
    {
        $message = '[B]'.__('request-log::request-log.url').":[/B] {$requestLog->url}\n";
        $message .= '[B]'.__('request-log::request-log.method').':[/B] '.$this->method($requestLog)."\n";
        $message .= '[B]'.__('request-log::request-log.status_code').":[/B] {$requestLog->status_code}\n";
        $message .= '[B]'.__('request-log::request-log.time').":[/B] {$requestLog->time}s\n";
        $message .= '[B]'.__('request-log::request-log.created_at').':[/B] '.$requestLog->created_at?->format('Y-m-d H:i:s')."\n\n";
        $message .= '[B]'.__('request-log::request-log.request_query').":[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getRequestQuery())."[/CODE]\n\n";
        $message .= '[B]'.__('request-log::request-log.request_body').":[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getRequestBody())."[/CODE]\n\n";
        $message .= '[B]'.__('request-log::request-log.response_body').":[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getResponseBody()).'[/CODE]';

        return $message;
    }
}
