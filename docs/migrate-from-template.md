# Замена RequestLog в шаблоне на Composer-пакет

Инструкция относится к `/home/kirill/PhpstormProjects/template`. Пакет находится в `/home/kirill/PhpstormProjects/RequestLog`.

## 1. Сохранить данные

Не выполняйте `migrate:rollback`, `migrate:fresh` и не удаляйте таблицу `request_logs`. Старые записи и права Filament Shield сохраняются.

Миграция пакета имеет то же имя `2025_01_30_155446_create_request_logs_table`, что и миграция шаблона. Если она уже есть в таблице `migrations`, Laravel не выполнит её повторно. Существующая схема совместима с моделью пакета, поэтому перенос данных не нужен.

## 2. Подключить пакет

Для соседнего каталога добавьте path repository в `composer.json` шаблона, сохранив уже существующие repositories:

```json
{
    "type": "path",
    "url": "../RequestLog",
    "options": {
        "symlink": true
    }
}
```

Добавьте в `require`:

```json
"fandeco/request-log": "*@dev"
```

После публикации пакета в Composer-репозиторий замените это на обычную версию и выполните:

```bash
composer require fandeco/request-log
```

Для локального path repository вместо этого выполните:

```bash
composer update fandeco/request-log --with-dependencies
php artisan vendor:publish --tag=request-log-config
```

## 3. Удалить старую реализацию

Удалите следующие файлы из шаблона:

```text
app/Http/Middleware/RequestLogMiddleware.php
app/Models/RequestLog.php
app/Policies/RequestLogPolicy.php
app/Filament/Helpers/RequestLogRelationManager.php
app/Filament/Resources/Dev/RequestLogs/Pages/ListRequestLogs.php
app/Filament/Resources/Dev/RequestLogs/Schemas/RequestLogForm.php
app/Filament/Resources/Dev/RequestLogs/Tables/RequestLogsTable.php
app/Filament/Resources/Dev/RequestLogs/RequestLogResource.php
app/Enums/Request/MethodsEnum.php
app/Enums/Request/TypeEnum.php
config/requestlog.php
database/migrations/2025_01_30_155446_create_request_logs_table.php
lang/ru/requestLogs.php
```

Enum’ы `MethodsEnum` и `TypeEnum` можно удалять только после проверки собственных доработок: в исходном шаблоне они используются только RequestLog. Вместо них пакет предоставляет `Fandeco\RequestLog\Enums\RequestMethod` и `RequestType`.

Удалите строку `"dev/request-logs"` из `lang/ru.json`: перевод названия теперь находится в пакете.

### `app/Providers/AppServiceProvider.php`

Удалите из `boot()` вызов:

```php
$this->macroWithLog();
```

Удалите весь метод `macroWithLog()` и ставшие ненужными импорты:

```php
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
```

Макрос теперь регистрирует `RequestLogServiceProvider` пакета. Пользовательский вызов `Http::withLog()` менять не требуется.

### `app/Helpers/function.php`

Удалите функцию `http_log_middleware()` целиком и следующие импорты, если они больше нигде не используются:

```php
use App\Models\RequestLog;
use GuzzleHttp\HandlerStack;
use GuzzleLogMiddleware\LogMiddleware;
use Monolog\Logger;
```

Пакет не использует `covergenius/guzzle_logger`. После проверки собственных доработок зависимость можно удалить:

```bash
composer remove covergenius/guzzle_logger
```

### `database/seeders/ShieldSeeder.php`

Существующие разрешения `ViewAny:RequestLog`, `View:RequestLog`, `ForceDeleteAny:RequestLog` и остальные оставьте. Policy пакета использует те же имена, поэтому перевыпускать права не требуется.

## 4. Подключить Filament plugin

В `app/Providers/Filament/AdminPanelProvider.php` добавьте:

```php
use Fandeco\RequestLog\Filament\RequestLogPlugin;
```

Добавьте plugin в существующий массив `->plugins([...])`:

```php
RequestLogPlugin::make(),
```

Старый ресурс из `app/Filament/Resources` удалён, поэтому `discoverResources()` больше не регистрирует его. Plugin регистрирует ресурс из пакета с прежним slug `dev/request-logs`.

Если в других ресурсах использовался relation manager, замените класс на:

```php
use Fandeco\RequestLog\Filament\RelationManagers\RequestLogRelationManager;
```

Для связи предметной модели с логами добавьте в неё `Fandeco\RequestLog\Models\Concerns\HasRequestLogs`.

## 5. Подключить входящие запросы

В исходном шаблоне middleware не был зарегистрирован глобально. Если логирование входящих запросов нужно, добавьте его явно в `bootstrap/app.php` к существующей конфигурации `withMiddleware`:

```php
use Fandeco\RequestLog\Http\Middleware\RequestLogMiddleware;

$middleware->api(append: [RequestLogMiddleware::class]);
```

Для web-группы используйте `$middleware->web(...)`. Не включайте одну и ту же группу и вложенные маршруты одновременно.

## 6. Перенести настройки

Старый `config/requestlog.php` заменяется опубликованным `config/request-log.php`.

Соответствие настроек:

| Старый параметр | Новый параметр |
|---|---|
| `requestlog.size_limit` | `request-log.body_limit` / `REQUEST_LOG_BODY_LIMIT` |
| `requestlog.backtrace_auto_detect` | удалён; в старой модели соответствующий метод не был реализован |
| срок хранения 30 дней в модели | `request-log.prune_after_days` / `REQUEST_LOG_PRUNE_AFTER_DAYS` |

По умолчанию дополнительно маскируются секреты и ограничивается запись бинарных ответов. Проверьте `hidden_headers`, `hidden_body_fields`, `incoming.except` и `outgoing.except` под проект.

Форматирование `generateBugReport()` и `generateCurlCommand()` вынесено в `Fandeco\RequestLog\Export\RequestLogExporter`. `generateBugReport()` теперь по умолчанию возвращает Markdown; прежний BBCode доступен через `generateBugReport(ReportFormat::Bitrix)`. Классы экспорта можно заменить параметрами `exporters.request`, `exporters.report` и `exporters.bitrix_report`.

## 7. Проверить обновление

```bash
composer dump-autoload
php artisan optimize:clear
php artisan migrate --pretend
php artisan migrate
php artisan test
```

На существующей базе `migrate --pretend` не должен показывать создание `request_logs`. На новой базе миграция пакета создаст таблицу автоматически.

Для функциональной проверки:

1. Выполните существующий вызов `Http::withLog()->get(...)` и убедитесь, что в ресурсе появилась запись типа `output`.
2. Вызовите маршрут с `RequestLogMiddleware` и проверьте запись типа `input`.
3. Проверьте, что `Authorization`, пароли и токены в записи заменены на `********`.
4. Откройте `dev/request-logs` пользователем с `ViewAny:RequestLog` и проверьте просмотр записи и фильтры.
5. Проверьте кнопку «Получить запрос» и оба варианта отчёта: Markdown и Bitrix (BBCode).

Плановая очистка старых записей включается отдельно:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('request-log:prune')->daily();
```
