<?php

namespace Traineratwot\RequestLog\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Traineratwot\RequestLog\Filament\Resources\RequestLogResource;

class RequestLogPlugin implements Plugin
{
    public static function make(): static
    {
        return new static;
    }

    public function getId(): string
    {
        return 'traineratwot-request-log';
    }

    public function register(Panel $panel): void
    {
        if (config('request-log.filament.enabled', true)) {
            $panel->resources([RequestLogResource::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
