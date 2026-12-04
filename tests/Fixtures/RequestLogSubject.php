<?php

namespace Fandeco\RequestLog\Tests\Fixtures;

use Fandeco\RequestLog\Models\Concerns\HasRequestLogs;
use Illuminate\Database\Eloquent\Model;

class RequestLogSubject extends Model
{
    use HasRequestLogs;

    protected $guarded = [];
}
