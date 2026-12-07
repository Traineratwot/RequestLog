<?php

namespace Traineratwot\RequestLog\Export;

use InvalidArgumentException;
use Traineratwot\RequestLog\Export\Contracts\ReportExporter;
use Traineratwot\RequestLog\Export\Contracts\RequestExporter;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogExporter
{
    public function request(RequestLog $requestLog): string
    {
        $exporter = $this->resolve(
            config('request-log.exporters.request', CurlRequestExporter::class),
            RequestExporter::class,
        );

        return $exporter->export($requestLog->loadBodies());
    }

    public function report(RequestLog $requestLog, ReportFormat $format = ReportFormat::Markdown): string
    {
        $default = $format === ReportFormat::Markdown ? MarkdownReportExporter::class : BitrixReportExporter::class;
        $exporter = $this->resolve(
            config("request-log.exporters.{$format->configKey()}", $default),
            ReportExporter::class,
        );

        return $exporter->export($requestLog->loadBodies());
    }

    private function resolve(string $class, string $contract): RequestExporter|ReportExporter
    {
        $exporter = app($class);

        if (! $exporter instanceof $contract) {
            throw new InvalidArgumentException("Exporter [{$class}] must implement [{$contract}].");
        }

        return $exporter;
    }
}
