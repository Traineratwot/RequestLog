<?php

namespace Fandeco\RequestLog\Models\Concerns;

use Fandeco\RequestLog\RequestLogFactory;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasRequestLogs
{
    public function requestLogs(): MorphMany
    {
        $model = app(RequestLogFactory::class)->modelClass();

        return $this->morphMany($model, 'subject');
    }
}
