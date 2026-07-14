<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Testing;

use Juzhax\AiClient\ApiKey;
use Juzhax\AiClient\Client;
use Juzhax\AiClient\Config;
use Juzhax\LaravelAiClient\AiPlatformManager;
use Juzhax\LaravelAiClient\Http\LaravelRequestFactory;
use Juzhax\LaravelAiClient\Http\LaravelStreamFactory;
use RuntimeException;

final class AiPlatformFake
{
    private readonly FakeHttpClient $http;

    private readonly Client $client;

    private readonly AiPlatformManager $manager;

    /** @param list<mixed> $responses */
    public function __construct(array $responses = [])
    {
        $this->http = new FakeHttpClient($responses);
        $this->client = new Client(
            new Config('https://ai-platform.test', new ApiKey('fake-key'), retry: 0),
            $this->http,
            new LaravelRequestFactory,
            new LaravelStreamFactory,
        );
        $this->manager = new AiPlatformManager($this->client);
    }

    /** @param list<mixed> $responses */
    public static function create(array $responses = []): self
    {
        return new self($responses);
    }

    public function client(): Client
    {
        return $this->client;
    }

    public function manager(): AiPlatformManager
    {
        return $this->manager;
    }

    public function assertAgentRan(string $agentKey): void
    {
        $this->assertRequested('/v1/agents/'.rawurlencode($agentKey).'/run', 'agent');
    }

    public function assertWorkflowRan(string $workflowSlug): void
    {
        $this->assertRequested('/v1/workflows/'.rawurlencode($workflowSlug).'/run', 'workflow');
    }

    public function assertNothingRan(): void
    {
        foreach ($this->http->requests() as $request) {
            if (str_contains($request->getUri()->getPath(), '/run')) {
                throw new RuntimeException('Expected no agent or workflow to run, but a run request was recorded.');
            }
        }
    }

    private function assertRequested(string $path, string $operation): void
    {
        foreach ($this->http->requests() as $request) {
            if ($request->getUri()->getPath() === $path) {
                return;
            }
        }

        throw new RuntimeException("Expected {$operation} request [{$path}] was not recorded.");
    }
}
