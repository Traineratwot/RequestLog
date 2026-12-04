<?php

namespace Fandeco\RequestLog\Export\Contracts;

use Fandeco\RequestLog\Models\RequestLog;

interface RequestExporter
{
    public function export(RequestLog $requestLog): string;
}
