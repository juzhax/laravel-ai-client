<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Jobs;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Juzhax\AiClient\Client;
use Juzhax\AiClient\Data\JsonData;
use Juzhax\AiClient\Exception\AuthenticationException;
use Juzhax\AiClient\Exception\ValidationException;
use Juzhax\AiClient\Requests\WorkflowRunRequest;
use Juzhax\LaravelAiClient\Events\FailureDetails;
use Juzhax\LaravelAiClient\Events\WorkflowRunCompleted;
use Juzhax\LaravelAiClient\Events\WorkflowRunFailed;
use Juzhax\LaravelAiClient\Events\WorkflowRunStarted;
use Juzhax\LaravelAiClient\Support\Configuration;
use stdClass;
use Throwable;

final class RunWorkflow implements ShouldQueue
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [1, 5, 15];

    public ?string $connection = null;

    public ?string $queue = null;

    /** @param array<string, mixed> $input */
    public function __construct(
        public readonly string $workflowSlug,
        public readonly array $input = [],
        public readonly ?string $correlationId = null,
    ) {
        $this->applyQueueConfiguration();
    }

    public function handle(Client $client, Dispatcher $events, Configuration $configuration): void
    {
        $this->dispatch($events, $configuration, new WorkflowRunStarted($this->workflowSlug, $this->correlationId));

        try {
            $request = new WorkflowRunRequest(new JsonData($this->object($this->input)));
            $response = $client->workflows()->run($this->workflowSlug, $request);
            $this->dispatch($events, $configuration, new WorkflowRunCompleted($this->workflowSlug, $response, $this->correlationId));
        } catch (AuthenticationException|ValidationException $exception) {
            $this->dispatchFailure($events, $configuration, $exception);
        } catch (Throwable $exception) {
            $this->dispatchFailure($events, $configuration, $exception);
            throw $exception;
        }
    }

    private function dispatchFailure(Dispatcher $events, Configuration $configuration, Throwable $exception): void
    {
        $this->dispatch($events, $configuration, new WorkflowRunFailed(
            $this->workflowSlug,
            FailureDetails::from($exception),
            $this->correlationId,
        ));
    }

    private function dispatch(Dispatcher $events, Configuration $configuration, object $event): void
    {
        if ($configuration->dispatchEvents) {
            $events->dispatch($event);
        }
    }

    /** @param array<string, mixed> $value */
    private function object(array $value): stdClass
    {
        /** @var stdClass */
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
    }

    private function applyQueueConfiguration(): void
    {
        $container = Container::getInstance();

        if ($container->bound(Configuration::class)) {
            $configuration = $container->make(Configuration::class);
            $this->connection = $configuration->queueConnection;
            $this->queue = $configuration->queue;
        }
    }
}
