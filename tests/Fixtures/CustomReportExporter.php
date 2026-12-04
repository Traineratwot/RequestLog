<?php

namespace Fandeco\RequestLog\Tests\Fixtures;

use Fandeco\RequestLog\Export\Contracts\ReportExporter;
use Fandeco\RequestLog\Models\RequestLog;

class CustomReportExporter implements ReportExporter
{
    public function export(RequestLog $requestLog): string
    {
        return 'custom-report-'.$requestLog->id;
    }
}
