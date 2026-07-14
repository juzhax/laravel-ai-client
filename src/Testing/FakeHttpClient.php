<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Testing;

use Closure;
use GuzzleHttp\Psr7\Response;
use Juzhax\AiClient\Responses\AgentResponse;
use Juzhax\AiClient\Responses\ApplicationResponse;
use Juzhax\AiClient\Responses\HealthResponse;
use Juzhax\AiClient\Responses\PromptResponse;
use Juzhax\AiClient\Responses\RequestResponse;
use Juzhax\AiClient\Responses\WorkflowRunResponse;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class FakeHttpClient implements ClientInterface
{
    /** @var list<mixed> */
    private array $responses;

    /** @var list<RequestInterface> */
    private array $requests = [];

    /** @param list<mixed> $responses */
    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        if ($this->responses === []) {
            throw new RuntimeException('No fake AI Platform response is available.');
        }

        $response = array_shift($this->responses);

        if ($response instanceof Closure || is_callable($response)) {
            $response = $response($request);
        }

        if ($response instanceof ResponseInterface) {
            return $response;
        }

        $data = $this->data($response);

        return new Response(200, ['Content-Type' => 'application/json'], json_encode(
            ['data' => $data],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        ));
    }

    /** @return list<RequestInterface> */
    public function requests(): array
    {
        return $this->requests;
    }

    /** @return array<string, mixed> */
    private function data(mixed $response): array
    {
        if (is_array($response)) {
            return $response;
        }

        return match (true) {
            $response instanceof HealthResponse => ['status' => $response->status],
            $response instanceof ApplicationResponse => ['id' => $response->id, 'name' => $response->name],
            $response instanceof AgentResponse => ['id' => $response->id, 'output' => $response->output],
            $response instanceof PromptResponse => ['content' => $response->content],
            $response instanceof WorkflowRunResponse => ['id' => $response->id, 'status' => $response->status],
            $response instanceof RequestResponse => ['id' => $response->id, 'status' => $response->status],
            default => throw new RuntimeException('Fake responses must be SDK response DTOs, arrays, callbacks, or PSR-7 responses.'),
        };
    }
}
