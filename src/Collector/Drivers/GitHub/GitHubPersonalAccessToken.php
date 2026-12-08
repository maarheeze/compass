<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

readonly class GitHubPersonalAccessToken implements GitHubToken
{
    public function __construct(
        private string $token,
    ) {
    }

    public function token(): string
    {
        return $this->token;
    }
}
