<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Tests\TestCase;

class ConnectionTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.connections.logs', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('request-log.connection', 'logs');
    }

    public function test_it_uses_the_configured_connection_for_migrations_and_models(): void
    {
        self::assertTrue(Schema::connection('logs')->hasTable('request_logs'));
        self::assertFalse(Schema::connection('testing')->hasTable('request_logs'));
        self::assertSame('logs', (new RequestLog)->getConnectionName());

        $log = RequestLog::start(RequestType::Output, 'https://example.com', 'GET');
        $log->end('ok', [], 200);

        self::assertSame(1, DB::connection('logs')->table('request_logs')->count());

        $migration = require __DIR__.'/../../database/migrations/2025_01_30_155446_create_request_logs_table.php';
        $migration->down();

        self::assertFalse(Schema::connection('logs')->hasTable('request_logs'));
    }
}
