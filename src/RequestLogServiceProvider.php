<?php

namespace Fandeco\RequestLog;

use Fandeco\RequestLog\Console\PruneRequestLogsCommand;
use Fandeco\RequestLog\Export\RequestLogExporter;
use Fandeco\RequestLog\Http\OutgoingRequestLogger;
use Fandeco\RequestLog\Support\BodySanitizer;
use Fandeco\RequestLog\Support\RequestLogContext;
use Fandeco\RequestLog\Support\RequestLogErrorReporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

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
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'request-log');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/request-log.php' => config_path('request-log.php'),
            ], 'request-log-config');

            $this->commands(PruneRequestLogsCommand::class);
        }

        Gate::policy(
            config('request-log.model', Models\RequestLog::class),
            config('request-log.policy', Policies\RequestLogPolicy::class),
        );

        if (! Http::hasMacro('withLog')) {
            Http::macro('withLog', function (?Model $subject = null): PendingRequest {
                $request = Http::withMiddleware(app(OutgoingRequestLogger::class));

                if ($subject) {
                    $request->withOptions(['request_log' => ['subject' => $subject]]);
                }

                return $request;
            });
        }
    }
}
