<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Feature;

use Juzhax\AiClient\Client;
use Juzhax\AiClient\Requests\AgentRunRequest;
use Juzhax\AiClient\Requests\WorkflowRunRequest;
use Juzhax\LaravelAiClient\Facades\AiPlatform;
use Juzhax\LaravelAiClient\Tests\TestCase;

final class FakeTest extends TestCase
{
    public function test_fake_uses_the_real_sdk_client_and_supports_assertions(): void
    {
        $fake = AiPlatform::fake([
            ['id' => 'agent_1', 'output' => 'hello'],
            ['id' => 'workflow_1', 'status' => 'complete'],
        ]);

        $agent = AiPlatform::agents()->run('support', new AgentRunRequest('Hi'));
        $workflow = AiPlatform::workflows()->run('generate-article', new WorkflowRunRequest);

        $fake->assertAgentRan('support');
        $fake->assertWorkflowRan('generate-article');
        self::assertSame('agent_1', $agent->id);
        self::assertSame('workflow_1', $workflow->id);
    }

    public function test_fake_can_assert_nothing_ran(): void
    {
        $fake = AiPlatform::fake();
        $fake->assertNothingRan();

        self::assertInstanceOf(Client::class, $fake->client());
    }
}
