<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;

test('token is the token of the source', function (): void {
    $sourceToken = fake()->sha1();

    $gitHubPersonalAccessToken = new GitHubPersonalAccessToken($sourceToken);
    $token = $gitHubPersonalAccessToken->token();

    expect($token)
        ->toBe($sourceToken);
});
