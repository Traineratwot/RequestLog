<?php

use Traineratwot\RequestLog\Export\BitrixReportExporter;
use Traineratwot\RequestLog\Export\CurlRequestExporter;
use Traineratwot\RequestLog\Export\MarkdownReportExporter;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\Policies\RequestLogPolicy;

return [
    'enabled' => env('REQUEST_LOG_ENABLED', true),

    'connection' => env('REQUEST_LOG_CONNECTION'),
    'table' => 'request_logs',
    'model' => RequestLog::class,
    'policy' => RequestLogPolicy::class,

    // Maximum size of each stored body in bytes. null or 0 means no limit;
    // -1 disables storing bodies (a non-empty body is replaced with a message saying so).
    'body_limit' => env('REQUEST_LOG_BODY_LIMIT', 20 * 1024),
    'mask' => '********',

    'capture' => [
        'request_body' => true,
        'response_body' => true,
        'headers' => true,
    ],

    'hidden_headers' => [
        'authorization',
        'proxy-authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
        'x-auth-token',
        'x-csrf-token',
        'x-xsrf-token',
        'php-auth-pw',
    ],

    'hidden_body_fields' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'client_secret',
        'secret',
        'api_key',
        'apikey',
    ],

    'binary_content_types' => [
        'application/octet-stream',
        'application/pdf',
        'image/*',
        'audio/*',
        'video/*',
        'font/*',
    ],

    'incoming' => [
        'enabled' => true,
        // Laravel path patterns, for example: 'up', 'livewire/*', 'api/health'.
        'except' => [],
    ],

    'outgoing' => [
        'enabled' => true,
        // Log every request made through the Http facade, not only Http::withLog().
        'global' => env('REQUEST_LOG_OUTGOING_GLOBAL', false),
        // URL patterns matched with Str::is(), for example: 'https://example.com/health*'.
        'except' => [],
    ],

    'prune_after_days' => (int) env('REQUEST_LOG_PRUNE_AFTER_DAYS', 30),

    'exporters' => [
        'request' => CurlRequestExporter::class,
        'report' => MarkdownReportExporter::class,
        'bitrix_report' => BitrixReportExporter::class,
    ],

    'authorization' => [
        // When disabled, the packaged policy allows every authenticated panel user.
        'enabled' => true,
        'permissions' => [
            'viewAny' => 'ViewAny:RequestLog',
            'view' => 'View:RequestLog',
            'create' => 'Create:RequestLog',
            'update' => 'Update:RequestLog',
            'delete' => 'Delete:RequestLog',
            'restore' => 'Restore:RequestLog',
            'forceDelete' => 'ForceDelete:RequestLog',
            'forceDeleteAny' => 'ForceDeleteAny:RequestLog',
            'restoreAny' => 'RestoreAny:RequestLog',
            'replicate' => 'Replicate:RequestLog',
            'reorder' => 'Reorder:RequestLog',
        ],
    ],

    'filament' => [
        'enabled' => true,
        'navigation_group' => 'Metrics',
        'navigation_sort' => 5000,
        'poll' => '30s',
        'pagination' => [10, 25, 50, 'all'],
    ],
];
