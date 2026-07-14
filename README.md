# Laravel AI Client

Laravel integration for the [Justin AI Platform](https://ai.justin.my), built as a thin convenience layer over [`juzhax/ai-client`](https://packagist.org/packages/juzhax/ai-client). It provides configuration, container bindings, a facade, diagnostics, queue jobs, events, and a transport-backed test fake. All REST communication is performed by the framework-independent SDK and is sent only to the configured Justin AI Platform URL.

Dependency injection is recommended. The facade is optional convenience.

## Requirements

- PHP 8.3 or newer
- Laravel 12 or 13 (Laravel 13 requires a compatible PHP version)
- `juzhax/ai-client` `dev-main` until that SDK publishes a stable release

## Installation

```bash
composer require juzhax/laravel-ai-client
```

Laravel discovers the service provider and optional `AiPlatform` alias through Composer. Publish the configuration when you need to customize it:

```bash
php artisan vendor:publish \
    --provider="Juzhax\LaravelAiClient\AiPlatformServiceProvider" \
    --tag="ai-platform-config"
```

Configure the platform endpoint and key:

```dotenv
AI_PLATFORM_URL=https://ai.justin.my
AI_PLATFORM_KEY=ai_live_xxxxx
AI_PLATFORM_TIMEOUT=30
AI_PLATFORM_RETRY=2
AI_PLATFORM_USER_AGENT=my-app/1.0
AI_PLATFORM_QUEUE_CONNECTION=
AI_PLATFORM_QUEUE=default
AI_PLATFORM_DISPATCH_EVENTS=true
AI_PLATFORM_DEBUG=false
```

The complete configuration includes nullable `default_workflow`, `default_agent`, and queue connection values. Configuration contains no closures and works with `php artisan config:cache`. Resolving the SDK client validates the URL, key, timeout, retry count, user agent, and queue settings without making a network call.

## Dependency injection

The provider registers singleton bindings for `Juzhax\AiClient\Client`, `AiPlatformManager`, `AiPlatformFactory`, the PSR HTTP factories, and the Laravel-backed PSR-18 transport.

```php
use Juzhax\AiClient\Client;

final class GenerateContent
{
    public function __construct(private readonly Client $client) {}

    public function health(): string
    {
        return $this->client->health()->ping()->status;
    }
}
```

The manager gives typed access to the SDK’s actual resources:

```php
use Juzhax\LaravelAiClient\AiPlatformManager;

$health = $manager->health();
$applications = $manager->applications();
$agents = $manager->agents();
$prompts = $manager->prompts();
$workflows = $manager->workflows();
$requests = $manager->requests();
$client = $manager->client();
```

The optional facade exposes the same methods:

```php
use Juzhax\LaravelAiClient\Facades\AiPlatform;

$health = AiPlatform::health()->ping();
$application = AiPlatform::applications()->me();
```

## SDK operations

Run an agent using the SDK request DTO:

```php
use Juzhax\AiClient\Requests\AgentRunRequest;

$result = AiPlatform::agents()->run(
    'support',
    new AgentRunRequest('Help me reset my password'),
);

echo $result->output;
```

Run and check a workflow:

```php
use Juzhax\AiClient\Data\JsonData;
use Juzhax\AiClient\Requests\WorkflowRunRequest;

$input = (object) ['customer_id' => 'cus_123', 'question' => 'Where is my order?'];
$run = AiPlatform::workflows()->run(
    'customer-support',
    new WorkflowRunRequest(new JsonData($input)),
);

$latest = AiPlatform::workflows()->status($run->id);
```

Check a platform request directly:

```php
$request = AiPlatform::requests()->find('req_123');
```

## Diagnostics

Display effective non-secret configuration:

```bash
php artisan ai-platform:config
```

Test health, optionally including authenticated application identity:

```bash
php artisan ai-platform:test
php artisan ai-platform:test --application
php artisan ai-platform:test --json
```

These commands show only whether a key is configured; they never print it. The connection command returns a non-zero exit code for configuration, authentication, validation, rate-limit, network, SDK, or unexpected failures.

## Queued jobs and events

The jobs implement `ShouldQueue`, resolve the SDK client only during execution, use the configured connection and queue, and serialize no API key or container service:

```php
use Juzhax\LaravelAiClient\Jobs\RunAgent;
use Juzhax\LaravelAiClient\Jobs\RunWorkflow;

dispatch(new RunAgent(
    agentKey: 'support',
    input: 'Help with order 123',
    context: ['locale' => 'en'],
    correlationId: 'web-42',
));

dispatch(new RunWorkflow(
    workflowSlug: 'generate-article',
    input: ['topic' => 'Laravel packages'],
    correlationId: 'web-43',
));
```

Transient failures are rethrown for the queue after the SDK has applied its own configured HTTP retries. Authentication and validation failures emit a failure event and complete without another queue attempt. Jobs have three attempts with 1, 5, and 15 second backoffs.

When `dispatch_events` is enabled, the package emits:

- `AgentRunStarted`, `AgentRunCompleted`, `AgentRunFailed`
- `WorkflowRunStarted`, `WorkflowRunCompleted`, `WorkflowRunFailed`

Events contain the agent/workflow identifier, nullable correlation ID, response DTO on success, or sanitized failure type/status on failure. They never contain credentials, authorization headers, or the submitted prompt/input.

## Error handling

The SDK hierarchy is preserved. Catch the exception that matches the recovery policy:

```php
use Juzhax\AiClient\Exception\AuthenticationException;
use Juzhax\AiClient\Exception\NetworkException;
use Juzhax\AiClient\Exception\RateLimitException;
use Juzhax\AiClient\Exception\ValidationException;
use Juzhax\LaravelAiClient\Exceptions\ConfigurationException;

try {
    $result = AiPlatform::agents()->run('support', new AgentRunRequest('Hello'));
} catch (ConfigurationException $exception) {
    // Invalid Laravel package configuration.
} catch (AuthenticationException $exception) {
    // Invalid or unauthorized key.
} catch (ValidationException $exception) {
    // Request rejected as invalid.
} catch (RateLimitException $exception) {
    // SDK retries were exhausted.
} catch (NetworkException $exception) {
    // Transport failure.
}
```

Other API failures remain `ApiException`; malformed responses remain `AiException`.

## Testing and fakes

The fake still returns a real final SDK `Client`; it replaces only PSR-18 transport responses. Queue arrays, SDK response DTOs, callbacks returning either form, or PSR-7 responses for custom status codes:

```php
use Juzhax\LaravelAiClient\Facades\AiPlatform;

$fake = AiPlatform::fake([
    ['id' => 'agent_run_1', 'output' => 'Mock result'],
    ['id' => 'workflow_run_1', 'status' => 'complete'],
]);

AiPlatform::agents()->run('support', new AgentRunRequest('Hello'));
AiPlatform::workflows()->run('generate-article', new WorkflowRunRequest);

$fake->assertAgentRan('support');
$fake->assertWorkflowRan('generate-article');
```

For explicit dependency injection:

```php
use Juzhax\AiClient\Client;
use Juzhax\LaravelAiClient\Testing\AiPlatformFake;

$fake = AiPlatformFake::create([['status' => 'ok']]);
$this->app->instance(Client::class, $fake->client());
$fake->assertNothingRan();
```

No package test makes a real HTTP request.

## Security

- Never log or expose `AI_PLATFORM_KEY`; the included redactor recursively masks common credential fields.
- Debug logging is disabled by default. This package does not log generated content.
- Avoid putting credentials or unnecessary personal data in queued input; queue payloads are serialized by Laravel.
- The transport sends requests only to `AI_PLATFORM_URL`. This package never contacts OpenAI, Anthropic, Gemini, Laravel AI, or another provider directly.

## Upgrading and development

Because the underlying SDK currently publishes only `dev-main`, review its changelog/API before updating the lock file. Once it tags a stable release, this package should move to the corresponding compatible stable constraint.

```bash
composer test
composer analyse
composer format
composer check
```
