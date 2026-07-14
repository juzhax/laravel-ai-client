<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

final readonly class WorkflowRunFailed
{
    public function __construct(
        public string $workflowSlug,
        public FailureDetails $failure,
        public ?string $correlationId = null,
    ) {}
}
