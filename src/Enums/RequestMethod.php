<?php

namespace Traineratwot\RequestLog\Enums;

enum RequestMethod: string
{
    case GET = 'GET';
    case POST = 'POST';
    case PUT = 'PUT';
    case DELETE = 'DELETE';
    case PATCH = 'PATCH';
    case OPTIONS = 'OPTIONS';
    case HEAD = 'HEAD';
    case PURGE = 'PURGE';
    case TRACE = 'TRACE';
    case CONNECT = 'CONNECT';

    public function getLabel(): string
    {
        return $this->name;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::GET => 'primary',
            self::POST => 'success',
            self::PUT => 'warning',
            self::DELETE => 'danger',
            self::PATCH => 'info',
            default => 'gray',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
