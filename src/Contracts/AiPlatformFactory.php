<?php

declare(strict_types=1);

namespace Juzhax\LaravelAiClient\Contracts;

use Juzhax\AiClient\Client;

interface AiPlatformFactory
{
    public function client(): Client;
}
