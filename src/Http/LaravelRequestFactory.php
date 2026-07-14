<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Http;

use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\UriInterface;

final readonly class LaravelRequestFactory implements RequestFactoryInterface
{
    public function __construct(private HttpFactory $factory = new HttpFactory) {}

    /** @param UriInterface|string $uri */
    public function createRequest(string $method, $uri): RequestInterface
    {
        return $this->factory->createRequest($method, $uri);
    }
}
