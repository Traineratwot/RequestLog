<?php

namespace Fandeco\RequestLog\Export;

use Fandeco\RequestLog\Export\Concerns\FormatsLogData;
use Fandeco\RequestLog\Export\Contracts\ReportExporter;
use Fandeco\RequestLog\Models\RequestLog;

class BitrixReportExporter implements ReportExporter
{
    use FormatsLogData;

    public function export(RequestLog $requestLog): string
    {
        $message = "[B]URL:[/B] {$requestLog->url}\n";
        $message .= '[B]Method:[/B] '.$this->method($requestLog)."\n";
        $message .= "[B]Status Code:[/B] {$requestLog->status_code}\n";
        $message .= "[B]Time:[/B] {$requestLog->time}s\n";
        $message .= '[B]Created:[/B] '.$requestLog->created_at?->format('Y-m-d H:i:s')."\n\n";
        $message .= "[B]Request Query:[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getRequestQuery())."[/CODE]\n\n";
        $message .= "[B]Request Body:[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getRequestBody())."[/CODE]\n\n";
        $message .= "[B]Response Body:[/B]\n";
        $message .= '[CODE]'.$this->formatData($requestLog->getResponseBody()).'[/CODE]';

        return $message;
    }
}
