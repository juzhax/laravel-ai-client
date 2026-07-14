<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Feature;

use Illuminate\Support\ServiceProvider;
use Juzhax\AiClient\Client;
use Juzhax\AiClient\Resources\AgentsResource;
use Juzhax\AiClient\Resources\ApplicationsResource;
use Juzhax\AiClient\Resources\HealthResource;
use Juzhax\AiClient\Resources\PromptsResource;
use Juzhax\AiClient\Resources\RequestResource;
use Juzhax\AiClient\Resources\WorkflowResource;
use Juzhax\LaravelAiClient\AiPlatformManager;
use Juzhax\LaravelAiClient\AiPlatformServiceProvider;
use Juzhax\LaravelAiClient\Contracts\AiPlatformFactory;
use Juzhax\LaravelAiClient\Facades\AiPlatform;
use Juzhax\LaravelAiClient\Tests\TestCase;

final class ServiceProviderTest extends TestCase
{
    public function test_composer_declares_package_discovery(): void
    {
        $composer = json_decode(file_get_contents(__DIR__.'/../../composer.json'), true, flags: JSON_THROW_ON_ERROR);

        self::assertContains(AiPlatformServiceProvider::class, $composer['extra']['laravel']['providers']);
    }

    public function test_configuration_is_merged_and_publishable(): void
    {
        self::assertSame(30.0, (float) config('ai-platform.timeout'));
        self::assertSame('default', config('ai-platform.queue'));

        $paths = ServiceProvider::pathsToPublish(AiPlatformServiceProvider::class, 'ai-platform-config');
        self::assertCount(1, $paths);
        self::assertStringEndsWith('config/ai-platform.php', (string) array_key_first($paths));
    }

    public function test_client_and_manager_are_singletons_and_injectable(): void
    {
        $first = $this->app->make(Client::class);

        self::assertSame($first, $this->app->make(Client::class));
        self::assertSame($first, $this->app->call(fn (Client $client): Client => $client));
        self::assertSame($this->app->make(AiPlatformManager::class), $this->app->make(AiPlatformFactory::class));
    }

    public function test_manager_returns_actual_sdk_resources(): void
    {
        $manager = $this->app->make(AiPlatformManager::class);

        self::assertInstanceOf(HealthResource::class, $manager->health());
        self::assertInstanceOf(ApplicationsResource::class, $manager->applications());
        self::assertInstanceOf(AgentsResource::class, $manager->agents());
        self::assertInstanceOf(PromptsResource::class, $manager->prompts());
        self::assertInstanceOf(WorkflowResource::class, $manager->workflows());
        self::assertInstanceOf(RequestResource::class, $manager->requests());
    }

    public function test_facade_resolves_manager(): void
    {
        self::assertSame($this->app->make(Client::class), AiPlatform::client());
    }

    public function test_config_contains_no_closures_and_can_be_exported(): void
    {
        $export = var_export(config('ai-platform'), true);

        self::assertStringContainsString('ai-platform.test', $export);
        self::assertStringNotContainsString('Closure', $export);
    }
}
