<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Http;

use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use Throwable;

final class LaravelNetworkException extends RuntimeException implements NetworkExceptionInterface
{
    public function __construct(private readonly RequestInterface $request, Throwable $previous)
    {
        parent::__construct('The AI Platform request could not be completed.', 0, $previous);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
