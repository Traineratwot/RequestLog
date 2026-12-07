<?php

namespace Traineratwot\RequestLog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Traineratwot\RequestLog\Enums\RequestMethod;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Support\BodySanitizer;
use Traineratwot\RequestLog\Support\RequestLogContext;

class RequestLog extends Model
{
    use Prunable;

    protected $guarded = ['id'];

    private float $timeStart;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->timeStart = hrtime(true);
    }

    public function getConnectionName(): ?string
    {
        return config('request-log.connection');
    }

    public function getTable(): string
    {
        return config('request-log.table', 'request_logs');
    }

    public static function forSubject(?Model $model, callable $callback): mixed
    {
        return app(RequestLogContext::class)->run($model, $callback);
    }

    public static function start(
        RequestType $type,
        string $url,
        string $method,
        string|array|object|null $requestBody = null,
        ?array $requestHeaders = null,
    ): static {
        $log = new static;
        $log->type = $type;
        $log->setUrl($url);
        $log->method = strtoupper($method);
        $log->setRequestBody($requestBody);
        $log->request_head = app(BodySanitizer::class)->headers($requestHeaders);
        $log->save();

        return $log;
    }

    public function end(
        string|array|object|null $responseBody = null,
        ?array $responseHeaders = null,
        ?int $statusCode = null,
        ?Model $subject = null,
    ): static {
        $contentType = $this->contentType($responseHeaders);

        if (app(BodySanitizer::class)->isBinary($contentType)) {
            $this->response_body = __('request-log::request-log.binary_body', ['type' => $contentType]);
        } else {
            $this->setResponseBody($responseBody);
        }

        $this->response_head = app(BodySanitizer::class)->headers($responseHeaders);
        $this->status_code = $statusCode;
        $this->time = (hrtime(true) - $this->timeStart) / 1_000_000_000;
        $this->completed = $statusCode !== null;
        $this->setSubject($subject ?? app(RequestLogContext::class)->subject());
        $this->save();

        return $this;
    }

    public function setRequestBody(string|array|object|null $body): static
    {
        $this->request_body = config('request-log.capture.request_body', true)
            ? app(BodySanitizer::class)->sanitize($body)
            : null;

        return $this;
    }

    public function setResponseBody(string|array|object|null $body): static
    {
        $this->response_body = config('request-log.capture.response_body', true)
            ? app(BodySanitizer::class)->sanitize($body)
            : null;

        return $this;
    }

    public function setUrl(mixed $url): static
    {
        $parts = explode('?', (string) $url, 2);
        $this->url = $parts[0];

        if (isset($parts[1])) {
            parse_str($parts[1], $query);
            $this->request_query = $query;
        }

        return $this;
    }

    public function setSubject(?Model $model): static
    {
        if ($model) {
            $this->subject()->associate($model);
        }

        return $this;
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function prunable(): Builder
    {
        $days = (int) config('request-log.prune_after_days', 30);

        return $days > 0
            ? $this->where('created_at', '<', now()->subDays($days))
            : $this->whereKey(null);
    }

    public function getRequestBody(): string|array|null
    {
        if (is_string($this->request_body) && json_validate($this->request_body)) {
            return Json::decode($this->request_body, true);
        }

        return $this->request_body;
    }

    public function getRequestQuery(): string|array|null
    {
        if (is_string($this->request_query) && json_validate($this->request_query)) {
            return Json::decode($this->request_query, true);
        }

        return $this->request_query;
    }

    public function getResponseBody(): string|array|null
    {
        if (is_string($this->response_body) && json_validate($this->response_body)) {
            return Json::decode($this->response_body, true);
        }

        return $this->response_body;
    }

    public function generateBugReport(ReportFormat $format = ReportFormat::Markdown): string
    {
        return app(RequestLogExporter::class)->report($this, $format);
    }

    public function generateCurlCommand(): string
    {
        return app(RequestLogExporter::class)->request($this);
    }

    protected function casts(): array
    {
        return [
            'type' => RequestType::class,
            'method' => RequestMethod::class,
            'request_head' => 'array',
            'response_head' => 'array',
            'request_query' => 'array',
            'completed' => 'boolean',
            'time' => 'float',
            'status_code' => 'integer',
        ];
    }

    private function contentType(?array $headers): ?string
    {
        foreach ($headers ?? [] as $name => $values) {
            if (strtolower((string) $name) === 'content-type') {
                return is_array($values) ? ($values[0] ?? null) : $values;
            }
        }

        return null;
    }
}
