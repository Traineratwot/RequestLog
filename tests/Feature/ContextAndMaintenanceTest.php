<?php

namespace Traineratwot\RequestLog\Tests\Feature;

use Filament\Actions\ActionGroup;
use Filament\Panel;
use Filament\Schemas\Schema as FilamentSchema;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Filament\RequestLogPlugin;
use Traineratwot\RequestLog\Filament\Resources\Pages\ListRequestLogs;
use Traineratwot\RequestLog\Filament\Resources\RequestLogResource;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Tests\Fixtures\RequestLogSubject;
use Traineratwot\RequestLog\Tests\TestCase;

class ContextAndMaintenanceTest extends TestCase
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

    public function test_it_restores_the_parent_subject_after_a_nested_context(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $parent = RequestLogSubject::create(['name' => 'Parent']);
        $child = RequestLogSubject::create(['name' => 'Child']);

        RequestLog::forSubject($parent, function () use ($child): void {
            RequestLog::forSubject($child, fn () => Http::withLog()->get('https://example.com/child'));
            Http::withLog()->get('https://example.com/parent');
        });

        $logs = RequestLog::query()->orderBy('id')->get();

        self::assertSame('Child', $logs[0]->subject->name);
        self::assertSame('Parent', $logs[1]->subject->name);
    }

    public function test_it_prunes_only_records_older_than_the_retention_period(): void
    {
        $old = RequestLog::start(RequestType::Output, 'https://example.com/old', 'GET');
        $old->end('ok', [], 200);
        $old->forceFill(['created_at' => now()->subDays(31)])->save();

        $recent = RequestLog::start(RequestType::Output, 'https://example.com/new', 'GET');
        $recent->end('ok', [], 200);

        $this->artisan('request-log:prune')->assertSuccessful();

        self::assertSame(['https://example.com/new'], RequestLog::query()->pluck('url')->all());
    }

    public function test_it_registers_the_filament_resource_through_the_plugin(): void
    {
        $panel = Panel::make();

        RequestLogPlugin::make()->register($panel);

        self::assertContains(RequestLogResource::class, $panel->getResources());
        self::assertSame(RequestLog::class, RequestLogResource::getModel());
        self::assertInstanceOf(FilamentSchema::class, RequestLogResource::form(FilamentSchema::make()));

        $table = RequestLogResource::table(Table::make(app(ListRequestLogs::class)));
        $actions = $table->getRecordActions();

        self::assertInstanceOf(Table::class, $table);

        $actionNames = [];

        foreach ($actions as $action) {
            foreach ($action instanceof ActionGroup ? $action->getFlatActions() : [$action] as $flatAction) {
                $actionNames[] = $flatAction->getName();
            }
        }

        self::assertContains('export_request', $actionNames);
        self::assertContains('export_markdown_report', $actionNames);
        self::assertContains('export_bitrix_report', $actionNames);
    }
}
