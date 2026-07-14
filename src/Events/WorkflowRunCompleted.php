<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

use Juzhax\AiClient\Responses\WorkflowRunResponse;

final readonly class WorkflowRunCompleted
{
    public function __construct(
        public string $workflowSlug,
        public WorkflowRunResponse $response,
        public ?string $correlationId = null,
    ) {}
}
