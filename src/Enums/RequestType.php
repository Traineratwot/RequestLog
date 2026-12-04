<?php

namespace Traineratwot\RequestLog\Enums;

enum RequestType: string
{
    case Input = 'input';
    case Output = 'output';

    public function getLabel(): string
    {
        return __("request-log::request-log.types.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Input => 'warning',
            self::Output => 'info',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Input => 'heroicon-c-arrow-left',
            self::Output => 'heroicon-c-arrow-right',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
