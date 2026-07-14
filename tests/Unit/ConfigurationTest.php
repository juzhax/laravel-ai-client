<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Unit;

use Juzhax\LaravelAiClient\Exceptions\ConfigurationException;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Support\Redactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    public function test_it_maps_all_configuration_values(): void
    {
        $configuration = Configuration::fromArray($this->valid([
            'timeout' => 12.5,
            'retry' => 4,
            'queue_connection' => 'redis',
            'queue' => 'ai',
        ]));

        self::assertSame(12.5, $configuration->timeout);
        self::assertSame(4, $configuration->retry);
        self::assertSame('redis', $configuration->queueConnection);
        self::assertSame('ai', $configuration->queue);
    }

    public function test_missing_api_key_is_rejected_only_when_required(): void
    {
        $configuration = Configuration::fromArray($this->valid(['key' => null]));

        $this->expectException(ConfigurationException::class);
        $configuration->requiredApiKey();
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_configuration_is_rejected(array $changes): void
    {
        $this->expectException(ConfigurationException::class);
        Configuration::fromArray($this->valid($changes));
    }

    public static function invalidValues(): iterable
    {
        yield 'non-http URL' => [['url' => 'ftp://example.test']];
        yield 'invalid URL' => [['url' => 'not-a-url']];
        yield 'zero timeout' => [['timeout' => 0]];
        yield 'negative retry' => [['retry' => -1]];
        yield 'invalid queue connection' => [['queue_connection' => []]];
    }

    public function test_redactor_recursively_redacts_secrets_and_case_variants(): void
    {
        $value = (new Redactor)->redact([
            'Authorization' => 'Bearer secret',
            'nested' => ['apiKey' => 'key', 'safe' => 'visible'],
            'cookie' => 'session',
        ]);

        self::assertSame('[REDACTED]', $value['Authorization']);
        self::assertSame('[REDACTED]', $value['nested']['apiKey']);
        self::assertSame('visible', $value['nested']['safe']);
        self::assertSame('[REDACTED]', $value['cookie']);
    }

    /** @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private function valid(array $changes = []): array
    {
        return array_replace([
            'url' => 'https://ai-platform.test',
            'key' => 'key',
            'timeout' => 30,
            'retry' => 2,
            'user_agent' => 'tests/1.0',
            'default_workflow' => null,
            'default_agent' => null,
            'queue_connection' => null,
            'queue' => 'default',
            'dispatch_events' => true,
            'debug' => false,
        ], $changes);
    }
}
