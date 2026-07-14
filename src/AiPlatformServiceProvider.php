<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;
use Juzhax\AiClient\Client;
use Juzhax\LaravelAiClient\Commands\ShowConfigurationCommand;
use Juzhax\LaravelAiClient\Commands\TestConnectionCommand;
use Juzhax\LaravelAiClient\Contracts\AiPlatformFactory;
use Juzhax\LaravelAiClient\Http\LaravelHttpClient;
use Juzhax\LaravelAiClient\Http\LaravelRequestFactory;
use Juzhax\LaravelAiClient\Http\LaravelStreamFactory;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Support\Redactor;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class AiPlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-platform.php', 'ai-platform');

        $this->app->singleton(Configuration::class, function ($app): Configuration {
            /** @var Repository $config */
            $config = $app->make(Repository::class);

            /** @var array<string, mixed> $values */
            $values = $config->get('ai-platform', []);

            return Configuration::fromArray($values);
        });

        $this->app->singleton(Redactor::class);
        $this->app->singleton(RequestFactoryInterface::class, LaravelRequestFactory::class);
        $this->app->singleton(StreamFactoryInterface::class, LaravelStreamFactory::class);
        $this->app->singleton(ClientInterface::class, function ($app): ClientInterface {
            return new LaravelHttpClient(
                $app->make(Factory::class),
                $app->make(Configuration::class)->timeout,
            );
        });

        $this->app->singleton(Client::class, function ($app): Client {
            return new Client(
                config: $app->make(Configuration::class)->sdkConfig(),
                httpClient: $app->make(ClientInterface::class),
                requestFactory: $app->make(RequestFactoryInterface::class),
                streamFactory: $app->make(StreamFactoryInterface::class),
            );
        });

        $this->app->singleton(AiPlatformManager::class);
        $this->app->alias(AiPlatformManager::class, AiPlatformFactory::class);
        $this->app->alias(AiPlatformManager::class, 'ai-platform');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/ai-platform.php' => $this->app->configPath('ai-platform.php'),
            ], 'ai-platform-config');

            $this->commands([
                ShowConfigurationCommand::class,
                TestConnectionCommand::class,
            ]);
        }
    }
}
