<?php

namespace Traineratwot\RequestLog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
                $this->body($request),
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

    /**
     * PHP consumes multipart bodies into $_POST/$_FILES, leaving getContent() empty,
     * so form fields and file metadata are logged instead.
     */
    private function body(Request $request): mixed
    {
        $content = $request->getContent();

        if ($content !== '' || ($request->request->count() === 0 && $request->files->count() === 0)) {
            return $content;
        }

        return array_replace_recursive(
            $request->request->all(),
            $this->describeFiles($request->allFiles()),
        );
    }

    private function describeFiles(array $files): array
    {
        return array_map(function (mixed $file): mixed {
            if (is_array($file)) {
                return $this->describeFiles($file);
            }

            if ($file instanceof UploadedFile) {
                return sprintf('[file: %s, %s, %d B]', $file->getClientOriginalName(), $file->getClientMimeType(), $file->getSize());
            }

            return null;
        }, $files);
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
