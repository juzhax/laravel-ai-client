<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final readonly class LaravelHttpClient implements ClientInterface
{
    public function __construct(private Factory $http, private float $timeout = 30.0) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        try {
            return $this->http
                ->withHeaders($request->getHeaders())
                ->withBody((string) $request->getBody())
                ->timeout($this->timeout)
                ->send($request->getMethod(), (string) $request->getUri())
                ->toPsrResponse();
        } catch (ConnectionException $exception) {
            throw new LaravelNetworkException($request, $exception);
        }
    }
}
