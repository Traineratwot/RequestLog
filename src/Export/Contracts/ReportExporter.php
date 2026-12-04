<?php

namespace Fandeco\RequestLog\Export\Contracts;

use Fandeco\RequestLog\Models\RequestLog;

interface ReportExporter
{
    public function export(RequestLog $requestLog): string;
}
