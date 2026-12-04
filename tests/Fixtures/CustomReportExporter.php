<?php

namespace Traineratwot\RequestLog\Tests\Fixtures;

use Traineratwot\RequestLog\Export\Contracts\ReportExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class CustomReportExporter implements ReportExporter
{
    public function export(RequestLog $requestLog): string
    {
        return 'custom-report-'.$requestLog->id;
    }
}
