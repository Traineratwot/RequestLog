<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Traineratwot\RequestLog\Http\Middleware\RequestLogMiddleware;

Route::redirect('/', '/admin');

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ru', 'en'], true), 404);

    session()->put('app_locale', $locale);
    app()->setLocale($locale);

    return redirect()->back();
})->name('locale.switch');

Route::get('/locale-debug', fn () => [
    'app' => app()->getLocale(),
    'session' => session('app_locale'),
]);

Route::get('/request-log-test', function () {
    return response()->json([
        'message' => 'Входящий запрос сохранён в RequestLog.',
        'random' => Str::random(16),
        'time' => now()->toIso8601String(),
    ]);
})->middleware(RequestLogMiddleware::class)->name('request-log-test');
