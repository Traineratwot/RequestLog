<?php

namespace Traineratwot\RequestLog\Http;

use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Traineratwot\RequestLog\Enums\RequestType;
use Traineratwot\RequestLog\Models\RequestLog;
use Traineratwot\RequestLog\RequestLogFactory;
use Traineratwot\RequestLog\Support\RequestLogErrorReporter;

class OutgoingRequestLogger
{
    public function __construct(
        private readonly RequestLogFactory $factory,
        private readonly RequestLogErrorReporter $errorReporter,
    ) {}

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $log = null;

            if ($this->shouldLog($request)) {
                try {
                    $log = $this->factory->start(
                        RequestType::Output,
                        (string) $request->getUri(),
                        $request->getMethod(),
                        $request->getBody(),
                        $request->getHeaders(),
                    );

                    $subject = $options['request_log']['subject'] ?? null;

                    if ($subject instanceof Model) {
                        $log->setSubject($subject);
                    }
                } catch (Throwable $exception) {
                    $this->errorReporter->report($exception);
                }
            }

            return $handler($request, $options)->then(
                function (ResponseInterface $response) use ($log) {
                    $this->finish($log, $response);

                    return $response;
                },
                function (mixed $reason) use ($log) {
                    $response = $reason instanceof RequestException ? $reason->getResponse() : null;
                    $message = $reason instanceof Throwable ? $reason->getMessage() : null;
                    $this->finish($log, $response, $message);

                    return Create::rejectionFor($reason);
                },
            );
        };
    }

    private function finish(?RequestLog $log, ?ResponseInterface $response, ?string $error = null): void
    {
        if (! $log) {
            return;
        }

        try {
            $log->end(
                $response?->getBody() ?? $error,
                $response?->getHeaders(),
                $response?->getStatusCode(),
            );
        } catch (Throwable $exception) {
            $this->errorReporter->report($exception);
        }
    }

    private function shouldLog(RequestInterface $request): bool
    {
        if (! config('request-log.enabled', true) || ! config('request-log.outgoing.enabled', true)) {
            return false;
        }

        $url = (string) $request->getUri();

        foreach (config('request-log.outgoing.except', []) as $pattern) {
            if (Str::is($pattern, $url)) {
                return false;
            }
        }

        return true;
    }
}
