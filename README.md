# RequestLog

Composer-пакет для Laravel 13, который сохраняет входящие и исходящие HTTP-запросы в базу данных. Включает middleware для входящих запросов, макрос `Http::withLog()`, Eloquent-модель, команду очистки и необязательный ресурс для Filament 5.

## Возможности

- запись URL, query-параметров, заголовков, тел, HTTP-статуса и длительности;
- связывание записи с любой Eloquent-моделью через polymorphic relation;
- маскирование секретов в заголовках, JSON и form-urlencoded;
- ограничение размера тел и пропуск бинарных ответов;
- исключение маршрутов и URL из логирования;
- корректная работа с `Http::fake()` и другими Guzzle/Laravel middleware;
- независимое подключение Filament plugin;
- очистка старых записей командой `request-log:prune`.

Ошибка записи лога не прерывает основной HTTP-запрос: она отправляется в системный лог Laravel, а исходный ответ или исключение сохраняется.

## Требования

- PHP 8.4+;
- Laravel 13;
- Filament 5.12+ только для административного ресурса.

## Установка

```bash
composer require fandeco/request-log
php artisan vendor:publish --tag=request-log-config
php artisan migrate
```

Service provider и миграция регистрируются автоматически. Публиковать миграцию не требуется.

Для локальной разработки из соседнего каталога добавьте в `composer.json` приложения:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../RequestLog",
            "options": {
                "symlink": true
            }
        }
    ],
    "require": {
        "fandeco/request-log": "*@dev"
    }
}
```

Затем выполните `composer update fandeco/request-log --with-dependencies`.

## Исходящие запросы

Вызов остаётся привычным для Laravel HTTP client:

```php
use Illuminate\Support\Facades\Http;

$response = Http::withLog()->get('https://api.example.com/users?active=1');

$response = Http::withLog()
    ->withToken($token)
    ->retry(2, 100)
    ->post('https://api.example.com/users', ['name' => 'John']);
```

Передать связанную модель можно аргументом макроса:

```php
Http::withLog($order)->post('https://api.example.com/orders', $payload);
```

Либо через контекст, который корректно восстанавливается после вложенных вызовов:

```php
use Fandeco\RequestLog\Models\RequestLog;

RequestLog::forSubject($order, function () use ($payload): void {
    Http::withLog()->post('https://api.example.com/orders', $payload);
});
```

## Входящие запросы

Подключите `RequestLogMiddleware` только к нужной группе маршрутов:

```php
use Fandeco\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(RequestLogMiddleware::class)->group(function (): void {
    Route::post('/orders', CreateOrderController::class);
});
```

Для всех API-маршрутов добавьте middleware в `bootstrap/app.php`:

```php
use Fandeco\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->api(append: [RequestLogMiddleware::class]);
})
```

Для web-группы используется `$middleware->web(...)`, а для всех запросов — `$middleware->append(...)`. Не подключайте middleware одновременно к группе и отдельному маршруту внутри неё, иначе появятся дубли записей.

## Связь с моделями

Добавьте trait в модель предметной области:

```php
use Fandeco\RequestLog\Models\Concerns\HasRequestLogs;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasRequestLogs;
}

$logs = $order->requestLogs;
```

Relation manager для Filament доступен как `Fandeco\RequestLog\Filament\RelationManagers\RequestLogRelationManager`.

## Filament

Добавьте plugin в panel provider:

```php
use Fandeco\RequestLog\Filament\RequestLogPlugin;

->plugins([
    RequestLogPlugin::make(),
])
```

Ресурс доступен по адресу `dev/request-logs` внутри панели. По умолчанию policy проверяет разрешения `ViewAny:RequestLog`, `View:RequestLog` и остальные разрешения из конфигурации. Очистка таблицы требует `ForceDeleteAny:RequestLog`.

Если в приложении не используется система разрешений, можно разрешить доступ всем пользователям, прошедшим аутентификацию в панели:

```php
'authorization' => [
    'enabled' => false,
],
```

Для отключения ресурса без удаления plugin установите `request-log.filament.enabled` в `false`.

## Конфигурация

Основные параметры `config/request-log.php`:

- `enabled` — общий выключатель, по умолчанию берётся из `REQUEST_LOG_ENABLED`;
- `body_limit` — максимальный размер каждого тела в байтах, по умолчанию 20 КиБ; `null` снимает лимит, `0` заменяет любое непустое тело сообщением;
- `capture` — независимое отключение тел запроса, тел ответа и заголовков;
- `hidden_headers`, `hidden_body_fields` — имена значений, заменяемых на `mask`;
- `incoming.except` — path-паттерны Laravel, например `up` или `api/health`;
- `outgoing.except` — URL-паттерны `Str::is()`, например `https://example.com/health*`;
- `prune_after_days` — срок хранения, по умолчанию 30 дней; `0` отключает удаление;
- `table`, `model`, `policy` — замена таблицы и классов расширениями приложения;
- `binary_content_types` — content-type ответов, тела которых не сохраняются;
- `filament` — навигация, polling и пагинация ресурса.

ENV-переменные:

```dotenv
REQUEST_LOG_ENABLED=true
REQUEST_LOG_BODY_LIMIT=20480
REQUEST_LOG_PRUNE_AFTER_DAYS=30
```

Маскирование по умолчанию покрывает `Authorization`, cookies, API key, пароли, токены и client secret. Перед включением логирования проверьте список под форматы своего приложения: XML и произвольный текст невозможно надёжно очистить по именам полей автоматически.

## Очистка старых записей

Разовый запуск:

```bash
php artisan request-log:prune
php artisan request-log:prune --chunk=500
```

В `routes/console.php` можно добавить расписание:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('request-log:prune')->daily();
```

## Проверка пакета

```bash
composer install
composer test
```

Команда запускает Pint и интеграционные тесты PHPUnit/Testbench на SQLite.

Обновление существующего шаблона описано в [docs/migrate-from-template.md](docs/migrate-from-template.md).
