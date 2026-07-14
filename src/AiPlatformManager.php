<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient;

use Juzhax\AiClient\Client;
use Juzhax\AiClient\Resources\AgentsResource;
use Juzhax\AiClient\Resources\ApplicationsResource;
use Juzhax\AiClient\Resources\HealthResource;
use Juzhax\AiClient\Resources\PromptsResource;
use Juzhax\AiClient\Resources\RequestResource;
use Juzhax\AiClient\Resources\WorkflowResource;
use Juzhax\LaravelAiClient\Contracts\AiPlatformFactory;

class AiPlatformManager implements AiPlatformFactory
{
    public function __construct(private readonly Client $client) {}

    public function client(): Client
    {
        return $this->client;
    }

    public function health(): HealthResource
    {
        return $this->client->health();
    }

    public function applications(): ApplicationsResource
    {
        return $this->client->applications();
    }

    public function agents(): AgentsResource
    {
        return $this->client->agents();
    }

    public function prompts(): PromptsResource
    {
        return $this->client->prompts();
    }

    public function workflows(): WorkflowResource
    {
        return $this->client->workflows();
    }

    public function requests(): RequestResource
    {
        return $this->client->requests();
    }
}
