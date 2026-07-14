<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

final readonly class WorkflowRunStarted
{
    public function __construct(public string $workflowSlug, public ?string $correlationId = null) {}
}
