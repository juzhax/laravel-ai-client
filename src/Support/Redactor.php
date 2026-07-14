<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Support;

final class Redactor
{
    private const REDACTED = '[REDACTED]';

    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'authorization',
        'proxy-authorization',
        'cookie',
        'set-cookie',
        'api_key',
        'apikey',
        'access_token',
        'refresh_token',
        'password',
        'secret',
        'client_secret',
        'signature',
    ];

    public function redact(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && $this->isSensitive($key)) {
            return self::REDACTED;
        }

        if (is_array($value)) {
            $redacted = [];

            foreach ($value as $itemKey => $item) {
                $redacted[$itemKey] = $this->redact($item, (string) $itemKey);
            }

            return $redacted;
        }

        if (is_object($value)) {
            return (object) $this->redact(get_object_vars($value));
        }

        return $value;
    }

    private function isSensitive(string $key): bool
    {
        $normalized = strtolower(str_replace([' ', '.'], ['_', '_'], $key));

        return in_array($normalized, self::SENSITIVE_KEYS, true);
    }
}
