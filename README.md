# RequestLog

A Composer package for Laravel 11–13 that stores incoming and outgoing HTTP requests in a database. It includes middleware for incoming requests, an `Http::withLog()` macro, an Eloquent model, a pruning command, and an optional resource for Filament 4 or 5.

## Features

- Logs URLs, query parameters, headers, bodies, HTTP status codes, and request duration.
- Associates log entries with any Eloquent model through a polymorphic relationship.
- Masks secrets in headers, JSON, and form-urlencoded data.
- Limits body size and skips binary bodies (by content type or invalid UTF-8).
- Excludes routes and URLs from logging.
- Works correctly with `Http::fake()` and other Guzzle/Laravel middleware.
- Supports the Filament plugin independently.
- Prunes old entries with the `request-log:prune` command.

A logging failure does not interrupt the main HTTP request: it is written to the Laravel log, while the original response or exception is preserved.

## Requirements

- PHP 8.2+
- Laravel 11, 12, or 13
- Filament 4 or 5, only for the admin resource

## Installation

```bash
composer require traineratwot/requestlog
php artisan vendor:publish --tag=request-log-config
php artisan migrate
```

The service provider and migration are registered automatically. There is no need to publish the migration; to customize it, run `php artisan vendor:publish --tag=request-log-migrations`.

### Existing Tables

If the `request_logs` table (or the table configured in `request-log.table`) was already created by another migration, the package migration skips creating it. The existing schema is not validated or upgraded automatically.

For legacy tables, check the `status_code` type: the current package migration defines it as a nullable unsigned small integer. If the column is a `varchar`, convert it to a numeric type in a separate application migration. Otherwise, the status range filters may compare codes as strings; for example, `'50' >= '400'` evaluates to true. Back up the table and ensure that existing values are numeric or `NULL` before converting the column.

For local development from an adjacent directory, add the following to your application's `composer.json`:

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

Then run `composer update traineratwot/requestlog --with-dependencies`.

## Outgoing Requests

Usage remains familiar to anyone using the Laravel HTTP client:

```php
use Illuminate\Support\Facades\Http;

$response = Http::withLog()->get('https://api.example.com/users?active=1');

$response = Http::withLog()
    ->withToken($token)
    ->retry(2, 100)
    ->post('https://api.example.com/users', ['name' => 'John']);
```

You can pass a related model as an argument to the macro:

```php
Http::withLog($order)->post('https://api.example.com/orders', $payload);
```

Alternatively, use a context that is correctly restored after nested calls:

```php
use Traineratwot\RequestLog\Models\RequestLog;

RequestLog::forSubject($order, function () use ($payload): void {
    Http::withLog()->post('https://api.example.com/orders', $payload);
});
```

You can also set the subject directly through Laravel Context, for example in middleware or a queued job:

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

The package reads this value with `Context::getHidden()`. Using `Context::add('request-log.subject', $order)` instead will **not** associate the request log with the model. Prefer `RequestLog::forSubject()` where possible: it restores the previous subject after the callback, including nested calls. An explicitly passed model, `Http::withLog($order)`, takes precedence over the context subject.

## Exporting Requests and Reports

The `RequestLogExporter` service generates a cURL command and a report for a saved entry:

```php
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;

$exporter = app(RequestLogExporter::class);

$curl = $exporter->request($requestLog);
$markdown = $exporter->report($requestLog);
$bitrix = $exporter->report($requestLog, ReportFormat::Bitrix);
```

Markdown is used by default. The Bitrix version contains BBCode (`[B]`, `[CODE]`). Report headings and resource labels are localized according to `app.locale`; the package includes Russian and English translations. The legacy model methods are retained as proxies:

```php
$curl = $requestLog->generateCurlCommand();
$markdown = $requestLog->generateBugReport();
$bitrix = $requestLog->generateBugReport(ReportFormat::Bitrix);
```

In Filament, each entry has a **Get Request** button and a **Get Report** dropdown with Markdown and Bitrix (BBCode) options. These actions immediately copy the result to the clipboard and display a Filament notification indicating whether copying succeeded or failed. They are also available in the URL field when viewing an entry.

### Replacing Exporters

The request exporter implements `Traineratwot\RequestLog\Export\Contracts\RequestExporter`, and the report exporter implements `ReportExporter`. Both interfaces contain an `export(RequestLog $requestLog): string` method.

Register your custom classes in `config/request-log.php`:

```php
'exporters' => [
    'request' => App\Services\RequestLog\CustomRequestExporter::class,
    'report' => App\Services\RequestLog\CustomMarkdownReportExporter::class,
    'bitrix_report' => App\Services\RequestLog\CustomBitrixReportExporter::class,
],
```

The `request` key replaces cURL export, `report` replaces the default Markdown export, and `bitrix_report` replaces the BBCode version.

## Incoming Requests

Apply `RequestLogMiddleware` only to the required route group:

```php
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(RequestLogMiddleware::class)->group(function (): void {
    Route::post('/orders', CreateOrderController::class);
});
```

To cover all API routes, add the middleware in `bootstrap/app.php`:

```php
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->api(append: [RequestLogMiddleware::class]);
})
```

Use `$middleware->web(...)` for the web group and `$middleware->append(...)` for all requests. Do not apply the middleware to both a group and an individual route within that group, or duplicate entries will be created.

## Model Relationships

Add the trait to your domain model:

```php
use Traineratwot\RequestLog\Models\Concerns\HasRequestLogs;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasRequestLogs;
}

$logs = $order->requestLogs;
```

The Filament relation manager is available as `Traineratwot\RequestLog\Filament\RelationManagers\RequestLogRelationManager`.

## Filament

Add the plugin to your panel provider:

```php
use Traineratwot\RequestLog\Filament\RequestLogPlugin;

->plugins([
    RequestLogPlugin::make(),
])
```

The resource is available at `dev/request-logs` within the panel. By default, the policy checks the `ViewAny:RequestLog` and `View:RequestLog` permissions, along with the other permissions listed in the configuration. Clearing the table requires `ForceDeleteAny:RequestLog`.

If your application does not use a permission system, you can allow access to all users authenticated in the panel:

```php
'authorization' => [
    'enabled' => false,
],
```

To disable the resource without removing the plugin, set `request-log.filament.enabled` to `false`.

## Configuration

The main options in `config/request-log.php` are:

- `enabled` — the global switch, read from `REQUEST_LOG_ENABLED` by default;
- `body_limit` — the maximum size of each body in bytes, 20 KiB by default; `null` or `0` removes the limit, and `-1` disables storing bodies: a non-empty body is replaced with a message saying that body storage is disabled;
- `capture` — independently disables request bodies, response bodies, and headers;
- `hidden_headers`, `hidden_body_fields` — names of values to replace with `mask`; `hidden_body_fields` also applies to query parameters;
- `incoming.except` — Laravel path patterns, such as `up` or `api/health`;
- `outgoing.global` — log every request made through the `Http` facade, not only `Http::withLog()` (`REQUEST_LOG_OUTGOING_GLOBAL`);
- `outgoing.except` — URL patterns for `Str::is()`, such as `https://example.com/health*`;
- `prune_after_days` — the retention period, 30 days by default; `0` disables pruning;
- `exporters` — classes for exporting requests, Markdown reports, and Bitrix BBCode reports;
- `connection` — the database connection used by the migration and model; `null` uses the default connection;
- `table`, `model`, `policy` — replace the table and classes with application-specific implementations;
- `binary_content_types` — request and response content types whose bodies are not stored;
- `filament` — resource navigation, polling, and pagination.

Environment variables:

```dotenv
REQUEST_LOG_ENABLED=true
REQUEST_LOG_CONNECTION=logs
REQUEST_LOG_BODY_LIMIT=20480
REQUEST_LOG_OUTGOING_GLOBAL=false
REQUEST_LOG_PRUNE_AFTER_DAYS=30
```

The default masking rules cover `Authorization`, cookies, API keys, passwords, tokens, and client secrets. Before enabling logging, review this list against your application's formats: XML and arbitrary text cannot be reliably sanitized automatically by field name.

## Pruning Old Entries

Run manually:

```bash
php artisan request-log:prune
php artisan request-log:prune --chunk=500
```

You can add a schedule in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('request-log:prune')->daily();
```

## Demo Application

The `example` directory contains a ready-to-use Laravel 13 + Filament 5 + SQLite project with a panel and demo buttons for incoming and outgoing requests:

```bash
cd example
composer run dev
```

Panel: `http://127.0.0.1:8000/admin`; username and password: `admin` / `admin`. See `example/README.md` for details.

## Testing the Package

```bash
composer install
composer test
```

This command runs Pint and the PHPUnit/Testbench integration tests on SQLite.
