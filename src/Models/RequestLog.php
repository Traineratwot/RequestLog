<?php

namespace Traineratwot\RequestLog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Traineratwot\RequestLog\Casts\RequestMethodCast;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Export\ReportFormat;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Support\BodySanitizer;
use Traineratwot\RequestLog\Support\RequestLogContext;

class RequestLog extends Model
{
    use Prunable;

    protected $guarded = ['id'];

    /**
     * Maximum length of the indexed url column.
     */
    public const URL_LENGTH = 255;

    /**
     * Potentially large columns that lists should not select.
     */
    public const BODY_COLUMNS = ['request_body', 'response_body'];

    /**
     * @var array<string, list<string>>
     */
    private static array $columnListings = [];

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
        $sanitizer = app(BodySanitizer::class);

        $log = new static;
        $log->type = $type;
        $log->setUrl($url);
        $log->method = $method;
        $log->setRequestBody($requestBody, $sanitizer->contentType($requestHeaders));
        $log->request_head = $sanitizer->headers($requestHeaders);
        // Bind the context subject right away so it is kept even if the request never finishes.
        $log->setSubject(app(RequestLogContext::class)->subject());
        // Written before the request is sent on purpose: if end() never runs (fatal error, timeout,
        // killed worker), an incomplete entry still shows that the request was made.
        $log->save();

        // Measure the request itself, not the insert above.
        $log->timeStart = hrtime(true);

        return $log;
    }

    public function end(
        string|array|object|null $responseBody = null,
        ?array $responseHeaders = null,
        ?int $statusCode = null,
        ?Model $subject = null,
    ): static {
        $sanitizer = app(BodySanitizer::class);

        $this->setResponseBody($responseBody, $sanitizer->contentType($responseHeaders));
        $this->response_head = $sanitizer->headers($responseHeaders);
        $this->status_code = $statusCode;
        $this->time = (hrtime(true) - $this->timeStart) / 1_000_000_000;
        $this->completed = $statusCode !== null;

        // An explicitly passed subject wins; otherwise keep the one bound at start
        // (for example, via Http::withLog($model)) and fall back to the current context.
        if ($subject) {
            $this->setSubject($subject);
        } elseif (! $this->subject_type) {
            $this->setSubject(app(RequestLogContext::class)->subject());
        }

        $this->save();

        return $this;
    }

    public function setRequestBody(string|array|object|null $body, ?string $contentType = null): static
    {
        $this->request_body = config('request-log.capture.request_body', true)
            ? app(BodySanitizer::class)->sanitize($body, $contentType)
            : null;

        return $this;
    }

    public function setResponseBody(string|array|object|null $body, ?string $contentType = null): static
    {
        $this->response_body = config('request-log.capture.response_body', true)
            ? app(BodySanitizer::class)->sanitize($body, $contentType)
            : null;

        return $this;
    }

    public function setUrl(mixed $url): static
    {
        $parts = explode('?', (string) $url, 2);
        $this->url = mb_substr($parts[0], 0, self::URL_LENGTH);

        if (isset($parts[1]) && $parts[1] !== '') {
            parse_str(explode('#', $parts[1], 2)[0], $query);
            $this->request_query = $query === [] ? null : app(BodySanitizer::class)->redact($query);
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

    /**
     * Select every column except the bodies.
     */
    public function scopeWithoutBodies(Builder $query): void
    {
        $key = $this->getConnectionName().'|'.$this->getTable();
        $columns = self::$columnListings[$key] ??= $this->getConnection()
            ->getSchemaBuilder()
            ->getColumnListing($this->getTable());

        $query->select($this->qualifyColumns(array_values(array_diff($columns, self::BODY_COLUMNS))));
    }

    /**
     * Load body columns that were left out of the select (see scopeWithoutBodies()).
     */
    public function loadBodies(): static
    {
        $missing = array_values(array_diff(self::BODY_COLUMNS, array_keys($this->getAttributes())));

        if ($missing === [] || ! $this->exists) {
            return $this;
        }

        $values = static::query()->whereKey($this->getKey())->toBase()->first($missing);

        if ($values) {
            $values = (array) $values;
            $this->setRawAttributes(array_merge($this->getAttributes(), $values));
            $this->syncOriginalAttributes(array_keys($values));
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
            'method' => RequestMethodCast::class,
            'request_head' => 'array',
            'response_head' => 'array',
            'request_query' => 'array',
            'completed' => 'boolean',
            'time' => 'float',
            'status_code' => 'integer',
        ];
    }
}
