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
use Juzhax\AiClient\Requests\AgentRunRequest;
use Juzhax\LaravelAiClient\Events\AgentRunCompleted;
use Juzhax\LaravelAiClient\Events\AgentRunFailed;
use Juzhax\LaravelAiClient\Events\AgentRunStarted;
use Juzhax\LaravelAiClient\Events\FailureDetails;
use Juzhax\LaravelAiClient\Support\Configuration;
use stdClass;
use Throwable;

final class RunAgent implements ShouldQueue
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [1, 5, 15];

    public ?string $connection = null;

    public ?string $queue = null;

    /** @param array<string, mixed> $context */
    public function __construct(
        public readonly string $agentKey,
        public readonly string $input,
        public readonly array $context = [],
        public readonly ?string $correlationId = null,
    ) {
        $this->applyQueueConfiguration();
    }

    public function handle(Client $client, Dispatcher $events, Configuration $configuration): void
    {
        $this->dispatch($events, $configuration, new AgentRunStarted($this->agentKey, $this->correlationId));

        try {
            $context = $this->context === [] ? null : new JsonData($this->object($this->context));
            $response = $client->agents()->run($this->agentKey, new AgentRunRequest($this->input, $context));
            $this->dispatch($events, $configuration, new AgentRunCompleted($this->agentKey, $response, $this->correlationId));
        } catch (AuthenticationException|ValidationException $exception) {
            $this->dispatchFailure($events, $configuration, $exception);
        } catch (Throwable $exception) {
            $this->dispatchFailure($events, $configuration, $exception);
            throw $exception;
        }
    }

    private function dispatchFailure(Dispatcher $events, Configuration $configuration, Throwable $exception): void
    {
        $this->dispatch($events, $configuration, new AgentRunFailed(
            $this->agentKey,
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
