<?php

namespace Traineratwot\RequestLog\Tests\Fixtures;

use Traineratwot\RequestLog\Export\Contracts\RequestExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class CustomRequestExporter implements RequestExporter
{
    public function export(RequestLog $requestLog): string
    {
        return 'custom-request-'.$requestLog->id;
    }
}
