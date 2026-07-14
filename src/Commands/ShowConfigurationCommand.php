<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Commands;

use Illuminate\Console\Command;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Support\Redactor;

final class ShowConfigurationCommand extends Command
{
    protected $signature = 'ai-platform:config';

    protected $description = 'Display the effective Justin AI Platform configuration without secrets';

    public function handle(Configuration $configuration, Redactor $redactor): int
    {
        /** @var array<int, array<int, string>> $rows */
        $rows = $redactor->redact([
            ['Base URL', $configuration->baseUrl],
            ['Timeout', (string) $configuration->timeout],
            ['Retry count', (string) $configuration->retry],
            ['User agent', $configuration->userAgent],
            ['Queue connection', $configuration->queueConnection ?? '(default)'],
            ['Queue name', $configuration->queue ?? '(default)'],
            ['API key configured', $configuration->apiKey !== null ? 'yes' : 'no'],
            ['Events enabled', $configuration->dispatchEvents ? 'yes' : 'no'],
        ]);

        $this->table(['Setting', 'Value'], $rows);

        return self::SUCCESS;
    }
}
