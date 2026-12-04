<?php

namespace Traineratwot\RequestLog\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Traineratwot\RequestLog\Models\Concerns\HasRequestLogs;

class RequestLogSubject extends Model
{
    use HasRequestLogs;

    protected $guarded = [];
}
