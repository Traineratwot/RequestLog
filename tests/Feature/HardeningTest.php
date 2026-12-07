<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Filament\Tables\Table;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Traineratwot\RequestLog\Enums\RequestMethod;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Filament\Resources\Pages\ListRequestLogs;
use Traineratwot\RequestLog\Filament\Resources\Tables\RequestLogsTable;
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Traineratwot\RequestLog\Http\OutgoingRequestLogger;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Support\BodySanitizer;
use Traineratwot\RequestLog\Tests\Fixtures\RequestLogSubject;
use Traineratwot\RequestLog\Tests\TestCase;

class HardeningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('request_log_subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_redacts_sensitive_query_parameters(): void
    {
        Http::fake(['*' => Http::response('ok')]);

        Http::withLog()->get('https://example.com/api?token=abc&page=2&nested[api_key]=xyz');

        $log = RequestLog::query()->sole();

        self::assertSame(
            ['token' => '********', 'page' => '2', 'nested' => ['api_key' => '********']],
            $log->request_query,
        );
        self::assertStringNotContainsString('abc', $log->generateCurlCommand());
    }

    public function test_an_explicit_subject_wins_over_the_context_subject(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $contextSubject = RequestLogSubject::create(['name' => 'User']);
        $explicitSubject = RequestLogSubject::create(['name' => 'Order']);

        RequestLog::forSubject($contextSubject, fn () => Http::withLog($explicitSubject)->get('https://example.com'));

        self::assertSame('Order', RequestLog::query()->sole()->subject->name);
    }

    public function test_the_context_subject_is_bound_when_the_log_starts(): void
    {
        $subject = RequestLogSubject::create(['name' => 'User']);

        $log = RequestLog::forSubject($subject, fn () => RequestLog::start(RequestType::Output, 'https://example.com', 'GET'));

        self::assertTrue($log->fresh()->subject->is($subject));
    }

    public function test_the_context_subject_is_hidden_from_log_metadata(): void
    {
        $subject = RequestLogSubject::create(['name' => 'User']);

        RequestLog::forSubject($subject, function (): void {
            self::assertSame([], Context::all());
        });
    }

    public function test_unknown_http_methods_are_stored_without_failing(): void
    {
        $log = RequestLog::start(RequestType::Input, 'https://example.com', 'propfind');

        $log = $log->fresh();

        self::assertNull($log->method);
        self::assertSame('PROPFIND', $log->getRawOriginal('method'));
        self::assertStringContainsString("curl -X 'PROPFIND'", $log->generateCurlCommand());
    }

    public function test_known_http_methods_are_cast_to_the_enum(): void
    {
        $log = RequestLog::start(RequestType::Input, 'https://example.com', 'trace')->fresh();

        self::assertSame(RequestMethod::TRACE, $log->method);
    }

    public function test_invalid_utf8_bodies_are_not_stored(): void
    {
        $body = app(BodySanitizer::class)->sanitize("\xFF\xD8\xFF\xE0binary");

        self::assertSame('Body was not stored because it is binary: application/octet-stream.', $body);
    }

    public function test_binary_request_bodies_are_detected_by_content_type(): void
    {
        $log = RequestLog::start(RequestType::Output, 'https://example.com', 'POST', 'raw', ['Content-Type' => ['application/pdf']]);

        self::assertSame('Body was not stored because it is binary: application/pdf.', $log->request_body);
    }

    public function test_a_negative_body_limit_disables_bodies_with_an_honest_message(): void
    {
        config()->set('request-log.body_limit', -1);

        $log = RequestLog::start(RequestType::Output, 'https://example.com', 'POST', '{"a":1}');
        $empty = RequestLog::start(RequestType::Output, 'https://example.com', 'GET', '');

        self::assertSame('Body was not stored because body storage is disabled.', $log->request_body);
        self::assertSame(
            'Body was not stored because body storage is disabled.',
            app(BodySanitizer::class)->sanitize(Utils::streamFor('{"a":1}')),
        );
        self::assertNull($empty->request_body);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function unlimitedBodyLimits(): array
    {
        return ['null' => [null], 'zero' => [0], 'zero string from env' => ['0']];
    }

    #[DataProvider('unlimitedBodyLimits')]
    public function test_null_or_zero_body_limit_stores_any_size(mixed $limit): void
    {
        config()->set('request-log.body_limit', $limit);
        $body = str_repeat('a', 100_000);

        self::assertSame($body, app(BodySanitizer::class)->sanitize($body));
        self::assertSame($body, app(BodySanitizer::class)->sanitize(Utils::streamFor($body)));
    }

    public function test_oversized_streams_are_rejected_without_reading_them(): void
    {
        config()->set('request-log.body_limit', 1024);
        $stream = Utils::streamFor(str_repeat('a', 4096));
        $stream->seek(10);

        self::assertSame('Body was not stored because it exceeds 1 KB.', app(BodySanitizer::class)->sanitize($stream));
        self::assertSame(10, $stream->tell());
    }

    public function test_long_urls_are_truncated_to_the_column_length(): void
    {
        $log = RequestLog::start(RequestType::Output, 'https://example.com/'.str_repeat('a', 500), 'GET');

        self::assertSame(RequestLog::URL_LENGTH, mb_strlen($log->url));
    }

    public function test_curl_export_keeps_the_body_verbatim_and_skips_computed_headers(): void
    {
        $log = RequestLog::start(RequestType::Output, 'https://example.com', 'POST', '{"filters":{},"list":[]}', [
            'Host' => ['example.com'],
            'Content-Length' => ['24'],
            'Accept' => ['application/json'],
        ]);

        $curl = app(RequestLogExporter::class)->request($log);

        self::assertStringContainsString('--data-raw \'{"filters":{},"list":[]}\'', $curl);
        self::assertStringNotContainsString('Content-Length', $curl);
        self::assertStringNotContainsString('Host:', $curl);
        self::assertStringContainsString("-H 'Accept: application/json'", $curl);
    }

    public function test_multipart_incoming_requests_log_fields_and_file_metadata(): void
    {
        Route::middleware(RequestLogMiddleware::class)->post('/_test/upload', fn () => response('ok'));

        $this->post('/_test/upload', [
            'title' => 'Report',
            'password' => 'secret',
            'document' => UploadedFile::fake()->create('report.pdf', 2, 'application/pdf'),
        ])->assertOk();

        $body = RequestLog::query()->sole()->getRequestBody();

        self::assertSame('Report', $body['title']);
        self::assertSame('********', $body['password']);
        self::assertStringStartsWith('[file: report.pdf, application/pdf,', $body['document']);
    }

    public function test_global_outgoing_logging_does_not_duplicate_with_log_requests(): void
    {
        config()->set('request-log.outgoing.global', true);
        Http::globalMiddleware(app(OutgoingRequestLogger::class));
        Http::fake(['*' => Http::response('ok')]);
        $subject = RequestLogSubject::create(['name' => 'Order']);

        Http::get('https://example.com/plain');
        Http::withLog($subject)->get('https://example.com/with-log');

        $logs = RequestLog::query()->orderBy('id')->get();

        self::assertCount(2, $logs);
        self::assertNull($logs[0]->subject);
        self::assertSame('Order', $logs[1]->subject->name);
    }

    public function test_time_excludes_the_initial_insert(): void
    {
        $log = RequestLog::start(RequestType::Output, 'https://example.com', 'GET');
        $log->end('ok', [], 200);

        self::assertLessThan(1, $log->time);
        self::assertGreaterThan(0, $log->time);
    }

    public function test_the_list_query_does_not_select_bodies(): void
    {
        $table = RequestLogsTable::table(Table::make(app(ListRequestLogs::class)))->query(RequestLog::query());

        $listSql = $table->getQuery()->toSql();

        self::assertStringNotContainsString('request_body', $listSql);
        self::assertStringNotContainsString('response_body', $listSql);
        self::assertStringContainsString('status_code', $listSql);
        if ((new \ReflectionMethod($table, 'getQuery'))->getNumberOfParameters() > 0) {
            self::assertStringContainsString('*', $table->getQuery(true)->toSql());
        }
    }

    public function test_bodies_are_loaded_on_demand_for_a_partial_record(): void
    {
        RequestLog::start(RequestType::Output, 'https://example.com', 'POST', '{"name":"John"}')->end('{"ok":true}', [], 200);

        $partial = RequestLog::query()->withoutBodies()->sole();

        self::assertArrayNotHasKey('request_body', $partial->getAttributes());
        self::assertStringContainsString('{"name":"John"}', app(RequestLogExporter::class)->request($partial));
        self::assertSame(['ok' => true], $partial->getResponseBody());
        self::assertFalse($partial->isDirty());
    }
}
