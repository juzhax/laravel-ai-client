<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Facades;

use Illuminate\Support\Facades\Facade;
use Juzhax\AiClient\Client;
use Juzhax\LaravelAiClient\AiPlatformManager;
use Juzhax\LaravelAiClient\Testing\AiPlatformFake;
use LogicException;

/** @mixin AiPlatformManager */
final class AiPlatform extends Facade
{
    /** @param list<mixed> $responses */
    public static function fake(array $responses = []): AiPlatformFake
    {
        $fake = new AiPlatformFake($responses);
        $application = self::getFacadeApplication();

        if ($application === null) {
            throw new LogicException('The AiPlatform facade has not been initialized.');
        }

        $application->instance('ai-platform', $fake->manager());
        $application->instance(AiPlatformManager::class, $fake->manager());
        $application->instance(Client::class, $fake->client());
        self::clearResolvedInstance('ai-platform');

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return 'ai-platform';
    }
}
