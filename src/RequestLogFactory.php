<?php

namespace Traineratwot\RequestLog;

use InvalidArgumentException;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogFactory
{
    public function make(): RequestLog
    {
        $class = $this->modelClass();

        return new $class;
    }

    public function start(
        RequestType $type,
        string $url,
        string $method,
        mixed $requestBody = null,
        ?array $requestHeaders = null,
    ): RequestLog {
        $class = $this->modelClass();

        return $class::start($type, $url, $method, $requestBody, $requestHeaders);
    }

    public function modelClass(): string
    {
        $class = config('request-log.model', RequestLog::class);

        if (! is_string($class) || ! is_a($class, RequestLog::class, true)) {
            throw new InvalidArgumentException('The request-log model must extend '.RequestLog::class.'.');
        }

        return $class;
    }
}
