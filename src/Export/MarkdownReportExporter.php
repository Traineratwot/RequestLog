<?php

namespace Traineratwot\RequestLog\Export;

use Traineratwot\RequestLog\Export\Concerns\FormatsLogData;
use Traineratwot\RequestLog\Export\Contracts\ReportExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class MarkdownReportExporter implements ReportExporter
{
    use FormatsLogData;

    public function export(RequestLog $requestLog): string
    {
        $method = $this->method($requestLog);
        $created = $requestLog->created_at?->format('Y-m-d H:i:s') ?? 'null';

        $title = __('request-log::request-log.report_title');
        $url = __('request-log::request-log.url');
        $methodLabel = __('request-log::request-log.method');
        $status = __('request-log::request-log.status_code');
        $time = __('request-log::request-log.time');
        $createdLabel = __('request-log::request-log.created_at');
        $query = __('request-log::request-log.request_query');
        $requestBody = __('request-log::request-log.request_body');
        $responseBody = __('request-log::request-log.response_body');

        return "# {$title}\n\n"
            ."- **{$url}:** {$requestLog->url}\n"
            ."- **{$methodLabel}:** {$method}\n"
            ."- **{$status}:** {$requestLog->status_code}\n"
            ."- **{$time}:** {$requestLog->time}s\n"
            ."- **{$createdLabel}:** {$created}\n\n"
            ."## {$query}\n\n"
            .$this->codeBlock($this->formatData($requestLog->getRequestQuery()), 'json')."\n\n"
            ."## {$requestBody}\n\n"
            .$this->codeBlock($this->formatData($requestLog->getRequestBody()), 'json')."\n\n"
            ."## {$responseBody}\n\n"
            .$this->codeBlock($this->formatData($requestLog->getResponseBody()), 'json');
    }

    private function codeBlock(string $content, string $language): string
    {
        preg_match_all('/`+/', $content, $matches);
        $sequences = array_map('strlen', $matches[0] ?? []);
        $longestSequence = $sequences === [] ? 0 : max($sequences);
        $fence = str_repeat('`', max(3, $longestSequence + 1));

        return $fence.$language."\n".$content."\n".$fence;
    }
}
