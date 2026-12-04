<?php

namespace Traineratwot\RequestLog\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Traineratwot\RequestLog\RequestLogFactory;

trait HasRequestLogs
{
    public function requestLogs(): MorphMany
    {
        $model = app(RequestLogFactory::class)->modelClass();

        return $this->morphMany($model, 'subject');
    }
}
