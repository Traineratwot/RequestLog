<?php

namespace Traineratwot\RequestLog\Export;

enum ReportFormat: string
{
    case Markdown = 'markdown';
    case Bitrix = 'bitrix';

    public function configKey(): string
    {
        return match ($this) {
            self::Markdown => 'report',
            self::Bitrix => 'bitrix_report',
        };
    }
}
