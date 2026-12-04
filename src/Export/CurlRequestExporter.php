<?php

namespace Traineratwot\RequestLog\Export;

use Traineratwot\RequestLog\Export\Concerns\FormatsLogData;
use Traineratwot\RequestLog\Export\Contracts\RequestExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class CurlRequestExporter implements RequestExporter
{
    use FormatsLogData;

    public function export(RequestLog $requestLog): string
    {
        $url = $requestLog->url;

        if ($requestLog->request_query) {
            $url .= '?'.http_build_query($requestLog->request_query);
        }

        $curl = 'curl -X '.escapeshellarg($this->method($requestLog)).' --url '.escapeshellarg($url);

        foreach ($requestLog->request_head ?? [] as $header => $values) {
            foreach (is_array($values) ? $values : [$values] as $value) {
                $curl .= " \\\n  -H ".escapeshellarg($header.': '.$value);
            }
        }

        if ($requestLog->request_body) {
            $body = $requestLog->request_body;

            if (json_validate($body)) {
                $body = json_encode(json_decode($body, true));
            }

            $curl .= " \\\n  --data-raw ".escapeshellarg($body);
        }

        return $curl;
    }
}
