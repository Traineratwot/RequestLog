<?php

namespace Traineratwot\RequestLog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Traineratwot\RequestLog\Filament\Resources\RequestLogResource;

class ListRequestLogs extends ListRecords
{
    protected static string $resource = RequestLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('truncate')
                ->label(__('request-log::request-log.clear'))
                ->color('danger')
                ->icon(Heroicon::Trash)
                ->requiresConfirmation()
                ->authorize('forceDeleteAny', RequestLogResource::getModel())
                ->action(function (): void {
                    $model = RequestLogResource::getModel();
                    $model::truncate();
                }),
        ];
    }
}
