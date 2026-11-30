<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

readonly class HttpExchangeLogger
{
    public function __construct(
        private CollectorLogger $collectorLogger,
    ) {
    }

    /**
     * @param callable(RequestInterface, array<mixed>): PromiseInterface $handler
     *
     * @return Closure(RequestInterface, array<mixed>): PromiseInterface
     */
    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $this->collectorLogger->debug('Request sent', [
                'method' => $request->getMethod(),
                'url' => (string) $request->getUri(),
                'body' => (string) $request->getBody(),
            ]);

            return $handler($request, $options)->then(function (ResponseInterface $response): ResponseInterface {
                $this->collectorLogger->debug('Answer received', [
                    'status' => $response->getStatusCode(),
                    'body' => (string) $response->getBody(),
                ]);

                return $response;
            });
        };
    }
}
