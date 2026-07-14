<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

use Juzhax\AiClient\Responses\AgentResponse;

final readonly class AgentRunCompleted
{
    public function __construct(
        public string $agentKey,
        public AgentResponse $response,
        public ?string $correlationId = null,
    ) {}
}
