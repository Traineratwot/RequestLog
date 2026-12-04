<?php

namespace Fandeco\RequestLog\Tests\Fixtures;

use Fandeco\RequestLog\Export\Contracts\RequestExporter;
use Fandeco\RequestLog\Models\RequestLog;

class CustomRequestExporter implements RequestExporter
{
    public function export(RequestLog $requestLog): string
    {
        return 'custom-request-'.$requestLog->id;
    }
}
