<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Filament\Actions\RequestLogExportActions;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Tests\Fixtures\CustomReportExporter;
use Traineratwot\RequestLog\Tests\Fixtures\CustomRequestExporter;
use Traineratwot\RequestLog\Tests\TestCase;

class ExportTest extends TestCase
{
    public function test_it_exports_a_curl_request(): void
    {
        $requestLog = $this->createRequestLog();

        $curl = app(RequestLogExporter::class)->request($requestLog);

        self::assertStringStartsWith("curl -X 'POST' --url 'https://example.com/users?active=1'", $curl);
        self::assertStringContainsString("-H 'Content-Type: application/json'", $curl);
        self::assertStringContainsString('--data-raw \'{"name":"John"}\'', $curl);
        self::assertSame($curl, $requestLog->generateCurlCommand());
    }

    public function test_it_exports_markdown_by_default(): void
    {
        $requestLog = $this->createRequestLog();

        $report = app(RequestLogExporter::class)->report($requestLog);

        self::assertStringStartsWith('# HTTP request report', $report);
        self::assertStringContainsString('- **Method:** POST', $report);
        self::assertStringContainsString('## Query parameters', $report);
        self::assertStringContainsString('"active": "1"', $report);
        self::assertStringContainsString('## Response body', $report);
        self::assertStringContainsString('"ok": true', $report);
        self::assertSame($report, $requestLog->generateBugReport());
    }

    public function test_it_exports_a_bitrix_bbcode_report(): void
    {
        $requestLog = $this->createRequestLog();

        $report = app(RequestLogExporter::class)->report($requestLog, ReportFormat::Bitrix);

        self::assertStringContainsString('[B]URL:[/B] https://example.com/users', $report);
        self::assertStringContainsString('[B]Method:[/B] POST', $report);
        self::assertStringContainsString('[CODE]', $report);
        self::assertSame($report, $requestLog->generateBugReport(ReportFormat::Bitrix));
    }

    public function test_reports_are_localized_in_russian(): void
    {
        app()->setLocale('ru');
        $requestLog = $this->createRequestLog();
        $exporter = app(RequestLogExporter::class);

        $markdown = $exporter->report($requestLog);
        $bitrix = $exporter->report($requestLog, ReportFormat::Bitrix);

        self::assertStringStartsWith('# Отчёт об HTTP-запросе', $markdown);
        self::assertStringContainsString('- **Метод:** POST', $markdown);
        self::assertStringContainsString('## Параметры запроса', $markdown);
        self::assertStringContainsString('## Тело ответа', $markdown);
        self::assertStringContainsString('[B]Метод:[/B] POST', $bitrix);
        self::assertStringContainsString('[B]Код ответа:[/B] 201', $bitrix);
    }

    public function test_exporters_can_be_replaced_in_the_configuration(): void
    {
        config()->set('request-log.exporters.request', CustomRequestExporter::class);
        config()->set('request-log.exporters.report', CustomReportExporter::class);
        $requestLog = $this->createRequestLog();
        $exporter = app(RequestLogExporter::class);

        self::assertSame('custom-request-'.$requestLog->id, $exporter->request($requestLog));
        self::assertSame('custom-report-'.$requestLog->id, $exporter->report($requestLog));
    }

    public function test_filament_actions_copy_exports_to_the_clipboard(): void
    {
        $requestLog = $this->createRequestLog();

        $curlHandler = RequestLogExportActions::request()
            ->record($requestLog)
            ->getAlpineClickHandler();
        $reportActions = RequestLogExportActions::reports()->getActions();
        $markdownHandler = $reportActions[0]->record($requestLog)->getAlpineClickHandler();
        $bitrixHandler = $reportActions[1]->record($requestLog)->getAlpineClickHandler();

        self::assertStringContainsString('navigator.clipboard.writeText', $curlHandler);
        self::assertStringContainsString('curl -X', $curlHandler);
        self::assertStringContainsString('new window.FilamentNotification().title', $curlHandler);
        self::assertStringContainsString('Copied to clipboard', $curlHandler);
        self::assertStringContainsString('Unable to copy to clipboard', $curlHandler);
        self::assertStringContainsString('.success().send()', $curlHandler);
        self::assertStringContainsString('.danger().send()', $curlHandler);
        self::assertStringContainsString('# HTTP request report', $markdownHandler);
        self::assertStringContainsString('[B]URL:[\\/B]', $bitrixHandler);
    }

    private function createRequestLog(): RequestLog
    {
        $requestLog = RequestLog::start(
            RequestType::Output,
            'https://example.com/users?active=1',
            'POST',
            ['name' => 'John'],
            ['Content-Type' => ['application/json']],
        );
        $requestLog->end(['ok' => true], ['Content-Type' => ['application/json']], 201);

        return $requestLog->fresh();
    }
}
