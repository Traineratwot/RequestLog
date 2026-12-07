<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Traineratwot\RequestLog\Tests\TestCase;

class MigrationTest extends TestCase
{
    public function test_it_skips_creating_an_existing_request_logs_table(): void
    {
        Schema::drop('request_logs');
        Schema::create('request_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('status_code')->nullable();
            $table->string('legacy_column')->nullable();
        });
        DB::table('migrations')
            ->where('migration', '2025_01_30_155446_create_request_logs_table')
            ->delete();

        $this->artisan('migrate')->assertSuccessful();

        self::assertTrue(Schema::hasColumn('request_logs', 'legacy_column'));
        self::assertSame(1, DB::table('migrations')
            ->where('migration', '2025_01_30_155446_create_request_logs_table')
            ->count());
    }
}
