<?php

namespace Traineratwot\RequestLog\Export\Contracts;

use Traineratwot\RequestLog\Models\RequestLog;

interface ReportExporter
{
    public function export(RequestLog $requestLog): string;
}
