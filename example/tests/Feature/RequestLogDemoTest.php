<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_credentials_work(): void
    {
        $this->seedAdmin();

        self::assertTrue(Auth::attempt(['email' => 'admin', 'password' => 'admin']));
    }

    public function test_incoming_demo_request_is_logged(): void
    {
        $this->get('/request-log-test')
            ->assertOk()
            ->assertJsonPath('message', 'Входящий запрос сохранён в RequestLog.');

        $log = RequestLog::query()->sole();

        self::assertSame(RequestType::Input, $log->type);
        self::assertSame(200, $log->status_code);
        self::assertSame('Входящий запрос сохранён в RequestLog.', $log->getResponseBody()['message']);
    }

    public function test_dashboard_page_renders(): void
    {
        $this->actingAs($this->seedAdmin());
        Filament::setCurrentPanel('admin');

        Livewire::test(Dashboard::class)->assertOk();
    }

    public function test_outgoing_macro_works_with_the_installed_guzzle_version(): void
    {
        Http::fake([
            'https://jsonplaceholder.typicode.com/posts/*' => Http::response(['id' => 1, 'title' => 'Test post']),
        ]);

        Http::withLog()->get('https://jsonplaceholder.typicode.com/posts/1');

        self::assertSame(RequestType::Output, RequestLog::query()->sole()->type);
    }

    public function test_dashboard_action_logs_an_outgoing_request(): void
    {
        Http::fake([
            'https://jsonplaceholder.typicode.com/posts/*' => Http::response(['id' => 1, 'title' => 'Test post']),
        ]);

        $this->actingAs($this->seedAdmin());
        Filament::setCurrentPanel('admin');

        Livewire::test(Dashboard::class)
            ->callAction('sendRandomRequest');

        $log = RequestLog::query()->sole();

        self::assertSame(RequestType::Output, $log->type);
        self::assertSame(200, $log->status_code);
        self::assertSame('Test post', $log->getResponseBody()['title']);
    }

    public function test_admin_can_open_the_request_log_resource(): void
    {
        $this->actingAs($this->seedAdmin());

        $this->get('/admin/dev/request-logs')
            ->assertOk()
            ->assertSee('Логи запросов');
    }

    public function test_locale_can_be_switched_between_russian_and_english(): void
    {
        $this->actingAs($this->seedAdmin());

        $this->get('/locale/en')
            ->assertRedirect()
            ->assertSessionHas('app_locale', 'en');

        $this->get('/admin/dev/request-logs')
            ->assertOk()
            ->assertSee('Request logs')
            ->assertSee('/locale/ru');

        $this->get('/locale/ru')
            ->assertRedirect()
            ->assertSessionHas('app_locale', 'ru');

        $this->get('/admin/dev/request-logs')
            ->assertOk()
            ->assertSee('Логи запросов')
            ->assertSee('/locale/en');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->get('/locale/de')->assertNotFound();
    }

    private function seedAdmin(): User
    {
        return User::updateOrCreate(
            ['email' => 'admin'],
            ['name' => 'admin', 'password' => 'admin'],
        );
    }
}
