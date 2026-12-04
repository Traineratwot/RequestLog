<?php

namespace Traineratwot\RequestLog\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

class RequestLogErrorReporter
{
    public function report(Throwable $exception): void
    {
        try {
            Log::error('Unable to write an HTTP request log.', ['exception' => $exception]);
        } catch (Throwable) {
            // Logging must never replace the original application response or exception.
        }
    }
}
