<?php

namespace Traineratwot\RequestLog\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;

/**
 * Keeps the current log subject in hidden Laravel Context: hidden values are not attached
 * to every log record, but still follow queued jobs dispatched inside forSubject().
 */
class RequestLogContext
{
    private const KEY = 'request-log.subject';

    public function run(?Model $model, callable $callback): mixed
    {
        $hasPrevious = Context::hasHidden(self::KEY);
        $previous = Context::getHidden(self::KEY);
        Context::addHidden(self::KEY, $model);

        try {
            return $callback();
        } finally {
            if ($hasPrevious) {
                Context::addHidden(self::KEY, $previous);
            } else {
                Context::forgetHidden(self::KEY);
            }
        }
    }

    public function subject(): ?Model
    {
        $subject = Context::getHidden(self::KEY);

        return $subject instanceof Model ? $subject : null;
    }
}
