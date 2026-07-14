<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Support;

use Juzhax\AiClient\ApiKey;
use Juzhax\AiClient\Config;
use Juzhax\LaravelAiClient\Exceptions\ConfigurationException;

final readonly class Configuration
{
    public function __construct(
        public string $baseUrl,
        public ?string $apiKey,
        public float $timeout,
        public int $retry,
        public string $userAgent,
        public ?string $defaultWorkflow,
        public ?string $defaultAgent,
        public ?string $queueConnection,
        public ?string $queue,
        public bool $dispatchEvents,
        public bool $debug,
    ) {
        $parts = parse_url($baseUrl);

        if (! filter_var($baseUrl, FILTER_VALIDATE_URL)
            || ! is_array($parts)
            || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            throw new ConfigurationException('AI Platform URL must be a valid HTTP or HTTPS URL.');
        }

        if ($timeout <= 0) {
            throw new ConfigurationException('AI Platform timeout must be greater than zero.');
        }

        if ($retry < 0) {
            throw new ConfigurationException('AI Platform retry count cannot be negative.');
        }

        if (trim($userAgent) === '') {
            throw new ConfigurationException('AI Platform user agent cannot be empty.');
        }
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        $queueConnection = $values['queue_connection'] ?? null;
        $queue = $values['queue'] ?? null;

        if (! is_null($queueConnection) && ! is_string($queueConnection)) {
            throw new ConfigurationException('AI Platform queue connection must be a string or null.');
        }

        if (! is_null($queue) && ! is_string($queue)) {
            throw new ConfigurationException('AI Platform queue name must be a string or null.');
        }

        return new self(
            baseUrl: self::string($values, 'url'),
            apiKey: self::nullableString($values['key'] ?? null),
            timeout: self::float($values, 'timeout'),
            retry: self::integer($values, 'retry'),
            userAgent: self::string($values, 'user_agent'),
            defaultWorkflow: self::nullableString($values['default_workflow'] ?? null),
            defaultAgent: self::nullableString($values['default_agent'] ?? null),
            queueConnection: $queueConnection,
            queue: $queue,
            dispatchEvents: (bool) ($values['dispatch_events'] ?? true),
            debug: (bool) ($values['debug'] ?? false),
        );
    }

    public function sdkConfig(): Config
    {
        return new Config(
            baseUrl: $this->baseUrl,
            apiKey: new ApiKey($this->requiredApiKey()),
            timeout: $this->timeout,
            userAgent: $this->userAgent,
            retry: $this->retry,
        );
    }

    public function requiredApiKey(): string
    {
        if ($this->apiKey === null || trim($this->apiKey) === '') {
            throw new ConfigurationException('AI Platform API key is not configured. Set AI_PLATFORM_KEY.');
        }

        return $this->apiKey;
    }

    /** @param array<string, mixed> $values */
    private static function string(array $values, string $key): string
    {
        $value = $values[$key] ?? null;

        if (! is_string($value)) {
            throw new ConfigurationException("AI Platform {$key} must be a string.");
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private static function float(array $values, string $key): float
    {
        $value = $values[$key] ?? null;

        if (! is_int($value) && ! is_float($value) && ! is_numeric($value)) {
            throw new ConfigurationException("AI Platform {$key} must be numeric.");
        }

        return (float) $value;
    }

    /** @param array<string, mixed> $values */
    private static function integer(array $values, string $key): int
    {
        $value = $values[$key] ?? null;

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new ConfigurationException("AI Platform {$key} must be an integer.");
        }

        return (int) $value;
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            throw new ConfigurationException('AI Platform optional configuration values must be strings or null.');
        }

        return $value;
    }
}
