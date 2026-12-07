<?php

namespace Traineratwot\RequestLog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Traineratwot\RequestLog\Console\PruneRequestLogsCommand;
use Traineratwot\RequestLog\Export\RequestLogExporter;
use Traineratwot\RequestLog\Http\OutgoingRequestLogger;
use Traineratwot\RequestLog\Support\BodySanitizer;
use Traineratwot\RequestLog\Support\RequestLogContext;
use Traineratwot\RequestLog\Support\RequestLogErrorReporter;

class RequestLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/request-log.php', 'request-log');

        $this->app->singleton(RequestLogFactory::class);
        $this->app->singleton(RequestLogExporter::class);
        $this->app->singleton(BodySanitizer::class);
        $this->app->singleton(RequestLogContext::class);
        $this->app->singleton(RequestLogErrorReporter::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'request-log');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/request-log.php' => config_path('request-log.php'),
            ], 'request-log-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'request-log-migrations');

            $this->commands(PruneRequestLogsCommand::class);
        }

        Gate::policy(
            config('request-log.model', Models\RequestLog::class),
            config('request-log.policy', Policies\RequestLogPolicy::class),
        );

        if (config('request-log.outgoing.global', false)) {
            Http::globalMiddleware(app(OutgoingRequestLogger::class));
        }

        if (! Http::hasMacro('withLog')) {
            Http::macro('withLog', function (?Model $subject = null): PendingRequest {
                // With global logging the middleware is already registered for every request.
                $request = config('request-log.outgoing.global', false)
                    ? Http::withOptions([])
                    : Http::withMiddleware(app(OutgoingRequestLogger::class));

                if ($subject) {
                    $request->withOptions(['request_log' => ['subject' => $subject]]);
                }

                return $request;
            });
        }
    }
}
