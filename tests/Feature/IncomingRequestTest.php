<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Tests\TestCase;

class IncomingRequestTest extends TestCase
{
    public function test_it_logs_incoming_requests_and_responses(): void
    {
        Route::middleware(RequestLogMiddleware::class)->post('/_test/log', function () {
            return response()->json(['received' => true], 202, ['X-Response' => 'yes']);
        });

        $this->withHeader('Authorization', 'Bearer secret')
            ->postJson('/_test/log?source=test', ['password' => 'secret', 'name' => 'John'])
            ->assertAccepted();

        $log = RequestLog::query()->sole();

        self::assertSame(RequestType::Input, $log->type);
        self::assertSame('http://localhost/_test/log', $log->url);
        self::assertSame(['source' => 'test'], $log->request_query);
        self::assertSame(['password' => '********', 'name' => 'John'], $log->getRequestBody());
        self::assertSame(['********'], $log->request_head['authorization']);
        self::assertSame(['received' => true], $log->getResponseBody());
        self::assertSame(['yes'], $log->response_head['x-response']);
        self::assertSame(202, $log->status_code);
        self::assertTrue($log->completed);
    }

    public function test_it_records_an_incomplete_log_and_rethrows_application_exceptions(): void
    {
        $this->withoutExceptionHandling();

        Route::middleware(RequestLogMiddleware::class)->get('/_test/exception', function (): void {
            throw new RuntimeException('Application failed');
        });

        try {
            $this->get('/_test/exception');
            self::fail('The application exception was not rethrown.');
        } catch (RuntimeException $exception) {
            self::assertSame('Application failed', $exception->getMessage());
        }

        $log = RequestLog::query()->sole();

        self::assertSame('Application failed', $log->response_body);
        self::assertNull($log->status_code);
        self::assertFalse($log->completed);
    }

    public function test_it_skips_excluded_incoming_paths(): void
    {
        config()->set('request-log.incoming.except', ['_test/health']);

        Route::middleware(RequestLogMiddleware::class)->get('/_test/health', fn () => response('ok'));

        $this->get('/_test/health')->assertOk();

        self::assertSame(0, RequestLog::query()->count());
    }
}
