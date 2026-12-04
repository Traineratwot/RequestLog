<?php

namespace Fandeco\RequestLog\Filament;

use Fandeco\RequestLog\Filament\Resources\RequestLogResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

class RequestLogPlugin implements Plugin
{
    public static function make(): static
    {
        return new static;
    }

    public function getId(): string
    {
        return 'fandeco-request-log';
    }

    public function register(Panel $panel): void
    {
        if (config('request-log.filament.enabled', true)) {
            $panel->resources([RequestLogResource::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
