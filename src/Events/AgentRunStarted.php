<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

final readonly class AgentRunStarted
{
    public function __construct(public string $agentKey, public ?string $correlationId = null) {}
}
