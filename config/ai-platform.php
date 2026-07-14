<?php

declare(strict_types=1);

return [
    'url' => env('AI_PLATFORM_URL', 'https://ai.justin.my'),
    'key' => env('AI_PLATFORM_KEY'),
    'timeout' => (float) env('AI_PLATFORM_TIMEOUT', 30),
    'retry' => (int) env('AI_PLATFORM_RETRY', 2),
    'user_agent' => env('AI_PLATFORM_USER_AGENT', 'juzhax-laravel-ai-client/1.0'),
    'default_workflow' => env('AI_PLATFORM_DEFAULT_WORKFLOW'),
    'default_agent' => env('AI_PLATFORM_DEFAULT_AGENT'),
    'queue_connection' => env('AI_PLATFORM_QUEUE_CONNECTION'),
    'queue' => env('AI_PLATFORM_QUEUE', 'default'),
    'dispatch_events' => (bool) env('AI_PLATFORM_DISPATCH_EVENTS', true),
    'debug' => (bool) env('AI_PLATFORM_DEBUG', false),
];
