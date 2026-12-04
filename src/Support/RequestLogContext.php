<?php

namespace Traineratwot\RequestLog\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;

class RequestLogContext
{
    private const KEY = 'request-log.subject';

    public function run(?Model $model, callable $callback): mixed
    {
        $hasPrevious = Context::has(self::KEY);
        $previous = Context::get(self::KEY);
        Context::add(self::KEY, $model);

        try {
            return $callback();
        } finally {
            if ($hasPrevious) {
                Context::add(self::KEY, $previous);
            } else {
                Context::forget(self::KEY);
            }
        }
    }

    public function subject(): ?Model
    {
        $subject = Context::get(self::KEY);

        return $subject instanceof Model ? $subject : null;
    }
}
