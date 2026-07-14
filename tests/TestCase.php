<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests;

use Juzhax\LaravelAiClient\AiPlatformServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [AiPlatformServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('ai-platform.key', 'test-key');
        $app['config']->set('ai-platform.url', 'https://ai-platform.test');
    }
}
