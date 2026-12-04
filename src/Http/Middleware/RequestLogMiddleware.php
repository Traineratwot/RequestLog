<?php

namespace Traineratwot\RequestLog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\RequestLogFactory;
use Traineratwot\RequestLog\Support\RequestLogErrorReporter;

class RequestLogMiddleware
{
    public function __construct(
        private readonly RequestLogFactory $factory,
        private readonly RequestLogErrorReporter $errorReporter,
    ) {}

    public static function using(string ...$parameters): string
    {
        return static::class.':'.implode(',', $parameters);
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldLog($request)) {
            return $next($request);
        }

        $log = null;

        try {
            $log = $this->factory->start(
                RequestType::Input,
                $request->fullUrl(),
                $request->method(),
                $request->getContent(),
                $request->headers->all(),
            );
        } catch (Throwable $exception) {
            $this->errorReporter->report($exception);
        }

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            try {
                $log?->end($exception->getMessage());
            } catch (Throwable $loggingException) {
                $this->errorReporter->report($loggingException);
            }

            throw $exception;
        }

        try {
            $content = $response->getContent();
            $log?->end(
                is_string($content) ? $content : null,
                $response->headers->all(),
                $response->getStatusCode(),
            );
        } catch (Throwable $exception) {
            $this->errorReporter->report($exception);
        }

        return $response;
    }

    private function shouldLog(Request $request): bool
    {
        if (! config('request-log.enabled', true) || ! config('request-log.incoming.enabled', true)) {
            return false;
        }

        foreach (config('request-log.incoming.except', []) as $pattern) {
            if (Str::is($pattern, $request->path())) {
                return false;
            }
        }

        return true;
    }
}
