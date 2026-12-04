<?php

namespace Fandeco\RequestLog\Export\Concerns;

use Fandeco\RequestLog\Models\RequestLog;
use Stringable;

trait FormatsLogData
{
    private function formatData(mixed $data): string
    {
        if (is_array($data) || is_object($data)) {
            return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null';
        }

        if ($data instanceof Stringable) {
            return (string) $data;
        }

        return $data ?: 'null';
    }

    private function method(RequestLog $requestLog): string
    {
        return $requestLog->method?->name ?? $requestLog->getRawOriginal('method') ?? 'POST';
    }
}
