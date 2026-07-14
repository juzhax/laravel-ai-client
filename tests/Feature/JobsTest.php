<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Feature;

use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use Juzhax\LaravelAiClient\Events\AgentRunCompleted;
use Juzhax\LaravelAiClient\Events\AgentRunFailed;
use Juzhax\LaravelAiClient\Events\AgentRunStarted;
use Juzhax\LaravelAiClient\Events\WorkflowRunCompleted;
use Juzhax\LaravelAiClient\Events\WorkflowRunStarted;
use Juzhax\LaravelAiClient\Jobs\RunAgent;
use Juzhax\LaravelAiClient\Jobs\RunWorkflow;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Testing\AiPlatformFake;
use Juzhax\LaravelAiClient\Tests\TestCase;

final class JobsTest extends TestCase
{
    public function test_agent_job_executes_sdk_request_and_dispatches_events(): void
    {
        Event::fake();
        $fake = new AiPlatformFake([['id' => 'agent_run_1', 'output' => 'done']]);
        $job = new RunAgent('support', 'Help', ['locale' => 'en'], 'corr-1');

        $job->handle($fake->client(), $this->app->make(Dispatcher::class), $this->configuration());

        $fake->assertAgentRan('support');
        Event::assertDispatched(AgentRunStarted::class);
        Event::assertDispatched(AgentRunCompleted::class, fn ($event): bool => $event->response->id === 'agent_run_1');
    }

    public function test_workflow_job_executes_sdk_request_and_dispatches_events(): void
    {
        Event::fake();
        $fake = new AiPlatformFake([['id' => 'workflow_run_1', 'status' => 'queued']]);
        $job = new RunWorkflow('generate-article', ['topic' => 'Laravel'], 'corr-2');

        $job->handle($fake->client(), $this->app->make(Dispatcher::class), $this->configuration());

        $fake->assertWorkflowRan('generate-article');
        Event::assertDispatched(WorkflowRunStarted::class);
        Event::assertDispatched(WorkflowRunCompleted::class, fn ($event): bool => $event->response->id === 'workflow_run_1');
    }

    public function test_permanent_agent_errors_are_not_rethrown_for_queue_retry(): void
    {
        Event::fake();
        $fake = new AiPlatformFake([
            new Response(422, [], '{"error":{"message":"invalid input","details":{"password":"hidden"}}}'),
        ]);

        (new RunAgent('support', 'bad'))->handle(
            $fake->client(),
            $this->app->make(Dispatcher::class),
            $this->configuration(),
        );

        Event::assertDispatched(AgentRunFailed::class, fn ($event): bool => $event->failure->status === 422
            && $event->failure->message === 'The AI Platform operation failed.');
    }

    public function test_events_can_be_disabled(): void
    {
        Event::fake();
        config()->set('ai-platform.dispatch_events', false);
        $this->app->forgetInstance(Configuration::class);
        $fake = new AiPlatformFake([['id' => 'run_1', 'output' => 'ok']]);

        (new RunAgent('support', 'hello'))->handle(
            $fake->client(),
            $this->app->make(Dispatcher::class),
            $this->configuration(),
        );

        Event::assertNothingDispatched();
    }

    public function test_jobs_use_configured_queue_without_serializing_clients_or_keys(): void
    {
        config()->set('ai-platform.queue_connection', 'redis');
        config()->set('ai-platform.queue', 'ai');
        config()->set('ai-platform.key', 'must-not-serialize');
        $this->app->forgetInstance(Configuration::class);

        $serialized = serialize(new RunWorkflow('flow', ['safe' => true]));

        self::assertStringContainsString('redis', $serialized);
        self::assertStringContainsString('ai', $serialized);
        self::assertStringNotContainsString('must-not-serialize', $serialized);
        self::assertStringNotContainsString('Juzhax\\AiClient\\Client', $serialized);
    }

    private function configuration(): Configuration
    {
        return $this->app->make(Configuration::class);
    }
}
