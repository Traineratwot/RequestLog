# RequestLog

Composer-пакет для Laravel 11–13, который сохраняет входящие и исходящие HTTP-запросы в базу данных. Включает middleware для входящих запросов, макрос `Http::withLog()`, Eloquent-модель, команду очистки и необязательный ресурс для Filament 4 или 5.

## Возможности

- запись URL, query-параметров, заголовков, тел, HTTP-статуса и длительности;
- связывание записи с любой Eloquent-моделью через polymorphic relation;
- маскирование секретов в заголовках, JSON и form-urlencoded;
- ограничение размера тел и пропуск бинарных тел (по content-type или невалидному UTF-8);
- исключение маршрутов и URL из логирования;
- корректная работа с `Http::fake()` и другими Guzzle/Laravel middleware;
- независимое подключение Filament plugin;
- очистка старых записей командой `request-log:prune`.

Ошибка записи лога не прерывает основной HTTP-запрос: она отправляется в системный лог Laravel, а исходный ответ или исключение сохраняется.

## Требования

- PHP 8.2+;
- Laravel 11, 12 или 13;
- Filament 4 или 5 только для административного ресурса.

## Установка

```bash
composer require traineratwot/requestlog
php artisan vendor:publish --tag=request-log-config
php artisan migrate
```

Service provider и миграция регистрируются автоматически. Публиковать миграцию не требуется; чтобы изменить её, выполните `php artisan vendor:publish --tag=request-log-migrations`.

### Существующая таблица

Если таблица `request_logs` (или указанная в `request-log.table`) уже создана другой миграцией, миграция пакета пропустит её создание. Существующая структура при этом не проверяется и не обновляется автоматически.

Для старых таблиц проверьте тип `status_code`: в текущей миграции пакета это nullable `unsignedSmallInteger`. Если столбец имеет тип `varchar`, преобразуйте его в числовой отдельной миграцией приложения. Иначе фильтры «код от/до» могут сравнивать коды как строки: например, `'50' >= '400'` окажется истинным. Перед преобразованием сделайте резервную копию и убедитесь, что существующие значения являются числами или `NULL`.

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
        "traineratwot/requestlog": "*@dev"
    }
}
```

Затем выполните `composer update traineratwot/requestlog --with-dependencies`.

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
use Traineratwot\RequestLog\Models\RequestLog;

RequestLog::forSubject($order, function () use ($payload): void {
    Http::withLog()->post('https://api.example.com/orders', $payload);
});
```

Также можно задать связанную модель напрямую через Laravel Context, например в middleware или queued job:

```php
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;

Context::addHidden('request-log.subject', $order);

try {
    Http::withLog()->post('https://api.example.com/orders', $payload);
} finally {
    Context::forgetHidden('request-log.subject');
}
```

Пакет читает это значение через `Context::getHidden()`. Вариант `Context::add('request-log.subject', $order)` **не свяжет** запись лога с моделью. По возможности используйте `RequestLog::forSubject()`: он восстанавливает предыдущую модель после callback, в том числе при вложенных вызовах. Модель, переданная явно через `Http::withLog($order)`, имеет приоритет над моделью из контекста.

## Экспорт запроса и отчёта

Сервис `RequestLogExporter` формирует cURL-команду и отчёт по сохранённой записи:

```php
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;

$exporter = app(RequestLogExporter::class);

$curl = $exporter->request($requestLog);
$markdown = $exporter->report($requestLog);
$bitrix = $exporter->report($requestLog, ReportFormat::Bitrix);
```

Markdown используется по умолчанию. Bitrix-вариант содержит BBCode (`[B]`, `[CODE]`). Заголовки отчётов и подписи ресурса локализуются по `app.locale`; в пакет включены русский и английский переводы. Старые методы модели сохранены как прокси:

```php
$curl = $requestLog->generateCurlCommand();
$markdown = $requestLog->generateBugReport();
$bitrix = $requestLog->generateBugReport(ReportFormat::Bitrix);
```

В Filament у каждой записи есть кнопка **«Получить запрос»** и выпадающая кнопка **«Получить отчёт»** с вариантами Markdown и Bitrix (BBCode). Действия сразу копируют результат в буфер обмена и показывают Filament-уведомление об успехе или ошибке копирования. Они также доступны в поле URL при просмотре записи.

### Замена экспортёров

Экспортёр запроса реализует `Traineratwot\RequestLog\Export\Contracts\RequestExporter`, экспортёр отчёта — `ReportExporter`. Оба интерфейса содержат метод `export(RequestLog $requestLog): string`.

Свои классы подключаются в `config/request-log.php`:

```php
'exporters' => [
    'request' => App\Services\RequestLog\CustomRequestExporter::class,
    'report' => App\Services\RequestLog\CustomMarkdownReportExporter::class,
    'bitrix_report' => App\Services\RequestLog\CustomBitrixReportExporter::class,
],
```

Ключ `request` заменяет cURL-экспорт, `report` — Markdown по умолчанию, `bitrix_report` — BBCode-вариант.

## Входящие запросы

Подключите `RequestLogMiddleware` только к нужной группе маршрутов:

```php
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(RequestLogMiddleware::class)->group(function (): void {
    Route::post('/orders', CreateOrderController::class);
});
```

Для всех API-маршрутов добавьте middleware в `bootstrap/app.php`:

```php
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->api(append: [RequestLogMiddleware::class]);
})
```

Для web-группы используется `$middleware->web(...)`, а для всех запросов — `$middleware->append(...)`. Не подключайте middleware одновременно к группе и отдельному маршруту внутри неё, иначе появятся дубли записей.

## Связь с моделями

Добавьте trait в модель предметной области:

```php
use Traineratwot\RequestLog\Models\Concerns\HasRequestLogs;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasRequestLogs;
}

$logs = $order->requestLogs;
```

Relation manager для Filament доступен как `Traineratwot\RequestLog\Filament\RelationManagers\RequestLogRelationManager`.

## Filament

Добавьте plugin в panel provider:

```php
use Traineratwot\RequestLog\Filament\RequestLogPlugin;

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
- `body_limit` — максимальный размер каждого тела в байтах, по умолчанию 20 КиБ; `null` или `0` снимает лимит, `-1` отключает сохранение тел: непустое тело заменяется сообщением о том, что сохранение тел отключено;
- `capture` — независимое отключение тел запроса, тел ответа и заголовков;
- `hidden_headers`, `hidden_body_fields` — имена значений, заменяемых на `mask`; `hidden_body_fields` применяется и к query-параметрам;
- `incoming.except` — path-паттерны Laravel, например `up` или `api/health`;
- `outgoing.global` — логировать все запросы через фасад `Http`, а не только `Http::withLog()` (`REQUEST_LOG_OUTGOING_GLOBAL`);
- `outgoing.except` — URL-паттерны `Str::is()`, например `https://example.com/health*`;
- `prune_after_days` — срок хранения, по умолчанию 30 дней; `0` отключает удаление;
- `exporters` — классы экспорта запроса, Markdown-отчёта и Bitrix BBCode-отчёта;
- `connection` — подключение к базе данных для миграции и модели; `null` использует подключение по умолчанию;
- `table`, `model`, `policy` — замена таблицы и классов расширениями приложения;
- `binary_content_types` — content-type запросов и ответов, тела которых не сохраняются;
- `filament` — навигация, polling и пагинация ресурса.

ENV-переменные:

```dotenv
REQUEST_LOG_ENABLED=true
REQUEST_LOG_CONNECTION=logs
REQUEST_LOG_BODY_LIMIT=20480
REQUEST_LOG_OUTGOING_GLOBAL=false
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

## Демо-приложение

В каталоге `example` находится готовый проект Laravel 13 + Filament 5 + SQLite с панелью и демо-кнопками для входящего и исходящего запросов:

```bash
cd example
composer run dev
```

Панель: `http://127.0.0.1:8000/admin`, логин и пароль: `admin` / `admin`. Подробности — в `example/README.md`.

## Проверка пакета

```bash
composer install
composer test
```

Команда запускает Pint и интеграционные тесты PHPUnit/Testbench на SQLite.
