<?php

namespace Traineratwot\RequestLog\Export;

use Traineratwot\RequestLog\Export\Concerns\FormatsLogData;
use Traineratwot\RequestLog\Export\Contracts\RequestExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class CurlRequestExporter implements RequestExporter
{
    use FormatsLogData;

    private const SKIPPED_HEADERS = ['content-length', 'host', 'transfer-encoding'];

    public function export(RequestLog $requestLog): string
    {
        $url = $requestLog->url;

        if ($requestLog->request_query) {
            $url .= '?'.http_build_query($requestLog->request_query);
        }

        $curl = 'curl -X '.escapeshellarg($this->method($requestLog)).' --url '.escapeshellarg($url);

        foreach ($requestLog->request_head ?? [] as $header => $values) {
            // curl computes these itself; a stale Content-Length makes it hang or truncate the body.
            if (in_array(strtolower((string) $header), self::SKIPPED_HEADERS, true)) {
                continue;
            }

            foreach (is_array($values) ? $values : [$values] as $value) {
                $curl .= " \\\n  -H ".escapeshellarg($header.': '.$value);
            }
        }

        if ($requestLog->request_body !== null && $requestLog->request_body !== '') {
            $curl .= " \\\n  --data-raw ".escapeshellarg($requestLog->request_body);
        }

        return $curl;
    }
}
