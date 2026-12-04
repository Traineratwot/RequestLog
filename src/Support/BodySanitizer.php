<?php

namespace Traineratwot\RequestLog\Support;

use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;
use Stringable;

class BodySanitizer
{
    public function sanitize(mixed $body): ?string
    {
        $body = $this->toString($body);

        if ($body === null || $body === '') {
            return null;
        }

        $body = $this->hideSensitiveFields($body);
        $limit = config('request-log.body_limit');
        $length = strlen($body);

        if ($limit === null || $length <= $limit) {
            return $body;
        }

        return __('request-log::request-log.body_limit', [
            'size' => Number::fileSize($limit),
        ]);
    }

    public function headers(?array $headers): ?array
    {
        if (! $headers || ! config('request-log.capture.headers', true)) {
            return null;
        }

        $hidden = array_map('strtolower', config('request-log.hidden_headers', []));
        $mask = config('request-log.mask', '********');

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

        $contentType = strtolower(trim(explode(';', $contentType)[0]));

        foreach (config('request-log.binary_content_types', []) as $pattern) {
            if (Str::is($pattern, $contentType)) {
                return true;
            }
        }

        return false;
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

    private function redact(array $data): array
    {
        $hidden = array_map('strtolower', config('request-log.hidden_body_fields', []));
        $mask = config('request-log.mask', '********');

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $hidden, true)) {
                $data[$key] = $mask;
            } elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
