<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('request-log.connection'));
        $tableName = config('request-log.table', 'request_logs');

        if ($schema->hasTable($tableName)) {
            return;
        }

        $schema->create($tableName, function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index();
            $table->string('url')->nullable()->index();
            $table->string('method', 16)->nullable()->index();
            $table->longText('request_body')->nullable();
            $table->json('request_query')->nullable();
            $table->longText('response_body')->nullable();
            $table->json('request_head')->nullable();
            $table->json('response_head')->nullable();
            $table->float('time')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable()->index();
            $table->boolean('completed')->default(false);
            $table->nullableMorphs('subject');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::connection(config('request-log.connection'))->dropIfExists(config('request-log.table', 'request_logs'));
    }
};
