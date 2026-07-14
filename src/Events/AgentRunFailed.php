<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

final readonly class AgentRunFailed
{
    public function __construct(
        public string $agentKey,
        public FailureDetails $failure,
        public ?string $correlationId = null,
    ) {}
}
