<?php

namespace Traineratwot\RequestLog\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Traineratwot\RequestLog\Enums\RequestMethod;

/**
 * Stores any HTTP method as an uppercase string and reads known ones back as an enum.
 *
 * An unknown method (WebDAV verbs, scanner noise) must never prevent a log from being written,
 * so it is stored as-is and read back as null; the raw value stays available via getRawOriginal().
 *
 * @implements CastsAttributes<RequestMethod|null, RequestMethod|string|null>
 */
class RequestMethodCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?RequestMethod
    {
        return is_string($value) ? RequestMethod::tryFrom(strtoupper($value)) : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value instanceof RequestMethod) {
            return $value->value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return substr(strtoupper((string) $value), 0, 16);
    }
}
