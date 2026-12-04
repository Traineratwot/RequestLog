<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Traineratwot\RequestLog\Enums\RequestMethod;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Tests\Fixtures\RequestLogSubject;
use Traineratwot\RequestLog\Tests\TestCase;

class OutgoingRequestTest extends TestCase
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

    public function test_it_logs_outgoing_requests_without_exposing_secrets(): void
    {
        Http::fake([
            'https://example.com/*' => Http::response('{"ok":true}', 201, ['Content-Type' => 'application/json']),
        ]);

        $subject = RequestLogSubject::create(['name' => 'Order']);
        $response = Http::withLog($subject)
            ->withHeaders(['Authorization' => 'Bearer secret', 'X-Request-Id' => 'request-id'])
            ->post('https://example.com/users?active=1', [
                'name' => 'John',
                'password' => 'secret',
                'nested' => ['access_token' => 'token'],
            ]);

        $log = RequestLog::query()->sole();

        self::assertTrue($response->created());
        self::assertSame(RequestType::Output, $log->type);
        self::assertSame(RequestMethod::POST, $log->method);
        self::assertSame('https://example.com/users', $log->url);
        self::assertSame(['active' => '1'], $log->request_query);
        self::assertSame([
            'name' => 'John',
            'password' => '********',
            'nested' => ['access_token' => '********'],
        ], $log->getRequestBody());
        self::assertSame(['********'], $log->request_head['Authorization']);
        self::assertSame(['request-id'], $log->request_head['X-Request-Id']);
        self::assertSame(['ok' => true], $log->getResponseBody());
        self::assertSame(201, $log->status_code);
        self::assertTrue($log->completed);
        self::assertGreaterThan(0, $log->time);
        self::assertTrue($log->subject->is($subject));
        self::assertSame(1, $subject->requestLogs()->count());
    }

    public function test_it_skips_excluded_outgoing_urls(): void
    {
        config()->set('request-log.outgoing.except', ['https://example.com/health*']);
        Http::fake(['*' => Http::response('ok')]);

        Http::withLog()->get('https://example.com/health?full=1');

        self::assertSame(0, RequestLog::query()->count());
    }

    public function test_it_honors_the_body_size_limit(): void
    {
        config()->set('request-log.body_limit', 10);
        Http::fake(['*' => Http::response('a response larger than ten bytes')]);

        Http::withLog()->post('https://example.com', ['content' => 'a request larger than ten bytes']);

        $log = RequestLog::query()->sole();

        self::assertStringContainsString('Body was not stored', $log->request_body);
        self::assertStringContainsString('Body was not stored', $log->response_body);
    }

    public function test_it_does_not_store_binary_response_bodies(): void
    {
        Http::fake(['*' => Http::response('binary', 200, ['Content-Type' => 'image/png'])]);

        Http::withLog()->get('https://example.com/image');

        self::assertSame(
            'Body was not stored because the response is binary: image/png.',
            RequestLog::query()->sole()->response_body,
        );
    }

    public function test_it_can_disable_outgoing_logging(): void
    {
        config()->set('request-log.outgoing.enabled', false);
        Http::fake(['*' => Http::response('ok')]);

        Http::withLog()->get('https://example.com');

        self::assertSame(0, RequestLog::query()->count());
    }
}
