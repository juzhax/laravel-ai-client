<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Http;

use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final readonly class LaravelStreamFactory implements StreamFactoryInterface
{
    public function __construct(private HttpFactory $factory = new HttpFactory) {}

    public function createStream(string $content = ''): StreamInterface
    {
        return $this->factory->createStream($content);
    }

    /** @param resource $resource */
    public function createStreamFromResource($resource): StreamInterface
    {
        return $this->factory->createStreamFromResource($resource);
    }

    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        try {
            return $this->factory->createStreamFromFile($filename, $mode);
        } catch (RuntimeException $exception) {
            throw $exception;
        }
    }
}
