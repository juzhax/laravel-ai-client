<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Tests\Unit;

use GuzzleHttp\Psr7\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Juzhax\LaravelAiClient\Http\LaravelHttpClient;
use Juzhax\LaravelAiClient\Http\LaravelNetworkException;
use PHPUnit\Framework\TestCase;

final class LaravelHttpClientTest extends TestCase
{
    public function test_it_preserves_request_and_converts_response(): void
    {
        $factory = new Factory;
        $factory->fake(['*' => $factory->response(['data' => ['ok' => true]], 201, ['X-Reply' => 'yes'])]);
        $client = new LaravelHttpClient($factory, 9.5);

        $response = $client->sendRequest(new Request(
            'PATCH',
            'https://ai-platform.test/v1/example?x=1',
            ['X-Custom' => ['one', 'two'], 'Content-Type' => 'application/json'],
            '{"hello":"world"}',
        ));

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('yes', $response->getHeaderLine('X-Reply'));
        self::assertStringContainsString('"ok":true', (string) $response->getBody());
        $factory->assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && $request->url() === 'https://ai-platform.test/v1/example?x=1'
            && $request->header('X-Custom') === ['one', 'two']
            && $request->body() === '{"hello":"world"}');
    }

    public function test_network_failures_become_psr_network_exceptions(): void
    {
        $factory = new Factory;
        $factory->fake(fn () => throw new ConnectionException('socket failed'));

        $request = new Request('GET', 'https://ai-platform.test/health');

        try {
            (new LaravelHttpClient($factory))->sendRequest($request);
            self::fail('Expected network exception.');
        } catch (LaravelNetworkException $exception) {
            self::assertSame($request, $exception->getRequest());
            self::assertStringNotContainsString('socket failed', $exception->getMessage());
        }
    }
}
