<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Feature;

use GuzzleHttp\Psr7\Response;
use Juzhax\AiClient\Client;
use Juzhax\LaravelAiClient\AiPlatformManager;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Testing\AiPlatformFake;
use Juzhax\LaravelAiClient\Tests\TestCase;

final class CommandsTest extends TestCase
{
    public function test_config_command_never_displays_api_key(): void
    {
        config()->set('ai-platform.key', 'super-secret-value');
        $this->app->forgetInstance(Configuration::class);

        $this->artisan('ai-platform:config')
            ->expectsOutputToContain('API key configured')
            ->doesntExpectOutputToContain('super-secret-value')
            ->assertSuccessful();
    }

    public function test_connection_command_succeeds_without_real_http(): void
    {
        $this->bindFake(new AiPlatformFake([
            ['status' => 'ok'],
            ['id' => 'app_123', 'name' => 'Demo'],
        ]));

        $this->artisan('ai-platform:test', ['--application' => true])
            ->expectsOutputToContain('Connection successful')
            ->expectsOutputToContain('app_123')
            ->assertSuccessful();
    }

    public function test_connection_command_handles_authentication_failure_safely(): void
    {
        $this->bindFake(new AiPlatformFake([
            new Response(401, [], '{"error":{"message":"bad key"}}'),
        ]));

        $this->artisan('ai-platform:test')
            ->expectsOutputToContain('Authentication failed')
            ->doesntExpectOutputToContain('bad key')
            ->assertFailed();
    }

    public function test_json_connection_output_is_valid_and_redacted(): void
    {
        $this->bindFake(new AiPlatformFake([['status' => 'ok']]));

        $this->artisan('ai-platform:test', ['--json' => true])
            ->expectsOutputToContain('"api_key_configured": true')
            ->doesntExpectOutputToContain('test-key')
            ->assertSuccessful();
    }

    private function bindFake(AiPlatformFake $fake): void
    {
        $this->app->instance(Client::class, $fake->client());
        $this->app->instance(AiPlatformManager::class, $fake->manager());
        $this->app->instance('ai-platform', $fake->manager());
    }
}
