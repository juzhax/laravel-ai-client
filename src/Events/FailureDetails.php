<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Events;

use Juzhax\AiClient\Exception\ApiException;
use Juzhax\LaravelAiClient\Support\Redactor;
use Throwable;

final readonly class FailureDetails
{
    /** @param array<string, mixed> $context */
    public function __construct(
        public string $type,
        public string $message,
        public ?int $status = null,
        public array $context = [],
    ) {}

    public static function from(Throwable $exception): self
    {
        $context = [];

        if ($exception instanceof ApiException) {
            $redacted = (new Redactor)->redact(get_object_vars($exception->error->details->value));

            if (is_array($redacted)) {
                $context = array_intersect_key($redacted, array_flip(['request_id', 'run_id']));
            }
        }

        return new self(
            type: $exception::class,
            message: 'The AI Platform operation failed.',
            status: $exception instanceof ApiException ? $exception->error->status : null,
            context: $context,
        );
    }
}
