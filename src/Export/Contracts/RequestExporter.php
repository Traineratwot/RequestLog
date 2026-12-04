<?php

namespace Traineratwot\RequestLog\Export\Contracts;

use Traineratwot\RequestLog\Models\RequestLog;

interface RequestExporter
{
    public function export(RequestLog $requestLog): string;
}
