<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use Throwable;
use Traineratwot\RequestLog\Filament\Resources\RequestLogResource;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Главная';

    protected static ?string $navigationLabel = 'Главная';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendRandomRequest')
                ->label('Случайный исходящий запрос')
                ->icon(Heroicon::ArrowUpRight)
                ->action(function (): void {
                    try {
                        $response = Http::withLog()
                            ->get('https://jsonplaceholder.typicode.com/posts/'.random_int(1, 100));

                        Notification::make()
                            ->title("Получен HTTP {$response->status()}")
                            ->body('Запрос и ответ сохранены в RequestLog.')
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Ошибка HTTP-запроса')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('incomingRequest')
                ->label('Проверить входящий запрос')
                ->icon(Heroicon::ArrowDownLeft)
                ->color('gray')
                ->url(route('request-log-test'), shouldOpenInNewTab: true),
            Action::make('viewRequestLogs')
                ->label('Открыть логи')
                ->icon(Heroicon::DocumentText)
                ->color('gray')
                ->url(RequestLogResource::getUrl()),
        ];
    }
}
