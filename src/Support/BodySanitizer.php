<?php

namespace Traineratwot\RequestLog\Support;

use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;
use Stringable;

class BodySanitizer
{
    private const DISABLED = -1;

    public function sanitize(mixed $body, ?string $contentType = null): ?string
    {
        $limit = $this->limit();

        if ($limit === self::DISABLED) {
            return $this->isEmpty($body) ? null : __('request-log::request-log.body_disabled');
        }

        if ($contentType !== null && $this->isBinary($contentType)) {
            return __('request-log::request-log.binary_body', ['type' => $this->mediaType($contentType)]);
        }

        // Do not read or decode a body that is already known to exceed the limit.
        if ($limit !== null && $this->knownSize($body) > $limit) {
            return $this->tooLarge($limit);
        }

        $body = $this->toString($body);

        if ($body === null || $body === '') {
            return null;
        }

        if ($limit !== null && strlen($body) > $limit) {
            return $this->tooLarge($limit);
        }

        if (! mb_check_encoding($body, 'UTF-8')) {
            return __('request-log::request-log.binary_body', [
                'type' => $contentType ? $this->mediaType($contentType) : 'application/octet-stream',
            ]);
        }

        return $this->hideSensitiveFields($body);
    }

    public function headers(?array $headers): ?array
    {
        if (! $headers || ! config('request-log.capture.headers', true)) {
            return null;
        }

        $hidden = array_map('strtolower', config('request-log.hidden_headers', []));
        $mask = $this->mask();

        foreach ($headers as $name => $value) {
            if (in_array(strtolower((string) $name), $hidden, true)) {
                $headers[$name] = is_array($value) ? [$mask] : $mask;
            }
        }

        return $headers;
    }

    public function isBinary(?string $contentType): bool
    {
        if (! $contentType) {
            return false;
        }

        $contentType = $this->mediaType($contentType);

        foreach (config('request-log.binary_content_types', []) as $pattern) {
            if (Str::is($pattern, $contentType)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace the values of sensitive keys, recursively.
     */
    public function redact(array $data): array
    {
        $hidden = array_map('strtolower', config('request-log.hidden_body_fields', []));
        $mask = $this->mask();

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $hidden, true)) {
                $data[$key] = $mask;
            } elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }

    public function contentType(?array $headers): ?string
    {
        foreach ($headers ?? [] as $name => $values) {
            if (strtolower((string) $name) === 'content-type') {
                $value = is_array($values) ? ($values[0] ?? null) : $values;

                return $value === null ? null : (string) $value;
            }
        }

        return null;
    }

    /**
     * null or 0 means no limit, a negative value disables storing bodies.
     */
    private function limit(): ?int
    {
        $limit = config('request-log.body_limit');

        if ($limit === null || $limit === '' || (int) $limit === 0) {
            return null;
        }

        return (int) $limit < 0 ? self::DISABLED : (int) $limit;
    }

    private function isEmpty(mixed $body): bool
    {
        if ($body instanceof StreamInterface) {
            return $body->getSize() === 0;
        }

        return $body === null || $body === '' || $body === [];
    }

    private function mask(): string
    {
        return (string) config('request-log.mask', '********');
    }

    private function mediaType(string $contentType): string
    {
        return strtolower(trim(explode(';', $contentType)[0]));
    }

    private function knownSize(mixed $body): int
    {
        if ($body instanceof StreamInterface) {
            return (int) $body->getSize();
        }

        return is_string($body) ? strlen($body) : 0;
    }

    private function tooLarge(int $limit): string
    {
        return __('request-log::request-log.body_limit', ['size' => $this->formatBytes($limit)]);
    }

    /**
     * Number::fileSize() requires ext-intl, which must not be a hard dependency of a logger.
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = (float) $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        $formatted = $unit === 0 ? (string) $bytes : rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.');

        return $formatted.' '.$units[$unit];
    }

    private function toString(mixed $body): ?string
    {
        if ($body instanceof StreamInterface) {
            if (! $body->isSeekable()) {
                return __('request-log::request-log.non_seekable_stream');
            }

            $position = $body->tell();
            $body->rewind();
            $contents = $body->getContents();
            $body->seek($position);

            return $contents;
        }

        if ($body instanceof Stringable) {
            return (string) $body;
        }

        if (is_array($body) || is_object($body)) {
            return json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }

        return $body === null ? null : (string) $body;
    }

    private function hideSensitiveFields(string $body): string
    {
        $decoded = json_decode($body, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $redacted = $this->redact($decoded);

            return $redacted === $decoded
                ? $body
                : json_encode($redacted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (str_contains($body, '=')) {
            parse_str($body, $decoded);

            if (is_array($decoded) && $decoded !== []) {
                $redacted = $this->redact($decoded);

                return $redacted === $decoded ? $body : http_build_query($redacted);
            }
        }

        return $body;
    }
}
