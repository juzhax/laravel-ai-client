<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Commands;

use Illuminate\Console\Command;
use Juzhax\AiClient\Exception\AiException;
use Juzhax\AiClient\Exception\ApiException;
use Juzhax\AiClient\Exception\AuthenticationException;
use Juzhax\AiClient\Exception\NetworkException;
use Juzhax\AiClient\Exception\RateLimitException;
use Juzhax\AiClient\Exception\ValidationException;
use Juzhax\LaravelAiClient\AiPlatformManager;
use Juzhax\LaravelAiClient\Exceptions\ConfigurationException;
use Juzhax\LaravelAiClient\Support\Configuration;
use Juzhax\LaravelAiClient\Support\Redactor;
use Throwable;

final class TestConnectionCommand extends Command
{
    protected $signature = 'ai-platform:test {--application : Also fetch the authenticated application identity} {--json : Output JSON}';

    protected $description = 'Test the connection to the Justin AI Platform';

    public function handle(Configuration $configuration, AiPlatformManager $manager, Redactor $redactor): int
    {
        $result = [
            'base_url' => $configuration->baseUrl,
            'api_key_configured' => $configuration->apiKey !== null,
        ];

        try {
            $configuration->requiredApiKey();
            $health = $manager->health()->ping();
            $result['health'] = $health->status;

            if ($this->option('application')) {
                $application = $manager->applications()->me();
                $result['application'] = ['id' => $application->id, 'name' => $application->name];
            }

            $result['ok'] = true;
            $this->renderRedacted($redactor, $result, true);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $result['ok'] = false;
            $result['error'] = $this->safeError($exception);
            $this->renderRedacted($redactor, $result, false);

            return self::FAILURE;
        }
    }

    /** @param array<string, mixed> $result */
    private function renderRedacted(Redactor $redactor, array $result, bool $success): void
    {
        $safe = $redactor->redact($result);

        if (! is_array($safe)) {
            throw new ConfigurationException('Unable to render AI Platform diagnostics safely.');
        }

        $this->render($safe, $success);
    }

    /** @param array<string, mixed> $result */
    private function render(array $result, bool $success): void
    {
        if ($this->option('json')) {
            $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $this->line($json);

            return;
        }

        $this->line('Base URL: '.$result['base_url']);
        $this->line('API key configured: '.($result['api_key_configured'] ? 'yes' : 'no'));

        if ($success) {
            $this->info('Connection successful (health: '.$result['health'].').');

            if (isset($result['application']) && is_array($result['application'])) {
                $this->line('Application: '.$result['application']['id'].' ('.($result['application']['name'] ?? 'unnamed').')');
            }
        } else {
            $this->error((string) $result['error']);
        }
    }

    private function safeError(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof ConfigurationException => $exception->getMessage(),
            $exception instanceof AuthenticationException => 'Authentication failed. Check AI_PLATFORM_KEY.',
            $exception instanceof ValidationException => 'The AI Platform rejected the request as invalid.',
            $exception instanceof RateLimitException => 'The AI Platform rate limit was exceeded after retries.',
            $exception instanceof NetworkException => 'The AI Platform could not be reached.',
            $exception instanceof ApiException => 'The AI Platform returned an API error (HTTP '.$exception->error->status.').',
            $exception instanceof AiException => 'The AI Platform response could not be processed.',
            default => 'The connection test failed unexpectedly.',
        };
    }
}
