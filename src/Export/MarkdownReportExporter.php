<?php

namespace Fandeco\RequestLog\Export;

use Fandeco\RequestLog\Export\Concerns\FormatsLogData;
use Fandeco\RequestLog\Export\Contracts\ReportExporter;
use Fandeco\RequestLog\Models\RequestLog;

class MarkdownReportExporter implements ReportExporter
{
    use FormatsLogData;

    public function export(RequestLog $requestLog): string
    {
        $method = $this->method($requestLog);
        $created = $requestLog->created_at?->format('Y-m-d H:i:s') ?? 'null';

        return "# HTTP request report\n\n"
            ."- **URL:** {$requestLog->url}\n"
            ."- **Method:** {$method}\n"
            ."- **Status code:** {$requestLog->status_code}\n"
            ."- **Time:** {$requestLog->time}s\n"
            ."- **Created:** {$created}\n\n"
            ."## Request query\n\n"
            .$this->codeBlock($this->formatData($requestLog->getRequestQuery()), 'json')."\n\n"
            ."## Request body\n\n"
            .$this->codeBlock($this->formatData($requestLog->getRequestBody()), 'json')."\n\n"
            ."## Response body\n\n"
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
