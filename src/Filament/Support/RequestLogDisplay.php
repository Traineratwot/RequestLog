<?php

namespace Traineratwot\RequestLog\Filament\Support;

use Traineratwot\RequestLog\Models\RequestLog;

/**
 * Formatting shared by the table and the view modal.
 */
class RequestLogDisplay
{
    public static function time(?float $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        return match (true) {
            $seconds < 0.001 => __('request-log::request-log.units.lt_ms'),
            $seconds < 1 => round($seconds * 1000).' '.__('request-log::request-log.units.ms'),
            default => round($seconds, 2).' '.__('request-log::request-log.units.s'),
        };
    }

    public static function timeColor(?float $seconds): string
    {
        return match (true) {
            $seconds === null => 'gray',
            $seconds > 25 => 'danger',
            $seconds > 15 => 'warning',
            $seconds < 5 => 'success',
            default => 'primary',
        };
    }

    public static function status(?RequestLog $record): ?string
    {
        if (! $record) {
            return null;
        }

        return $record->status_code !== null
            ? (string) $record->status_code
            : __('request-log::request-log.no_response');
    }

    public static function statusColor(?RequestLog $record): string
    {
        $code = $record?->status_code;

        return match (true) {
            $code === null || $code <= 0 || $code >= 400 => 'danger',
            $code >= 300 => 'warning',
            $code >= 200 => 'success',
            default => 'primary',
        };
    }

    public static function statusIcon(?RequestLog $record): string
    {
        return self::statusColor($record) === 'success' ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-circle';
    }

    public static function method(?RequestLog $record): ?string
    {
        if (! $record) {
            return null;
        }

        return $record->method?->getLabel() ?? $record->getRawOriginal('method');
    }

    public static function methodColor(?RequestLog $record): string
    {
        return $record?->method?->getColor() ?? 'gray';
    }

    public static function heading(?RequestLog $record): string
    {
        $label = __('request-log::request-log.label');

        return $record ? "{$label} #{$record->getKey()}" : $label;
    }
}
