<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubAnsweredNotFound;

test('github answered not found holds the exception behind it', function (): void {
    $exception = new RuntimeException(fake()->sentence());

    $gitHubAnsweredNotFound = new GitHubAnsweredNotFound($exception);

    expect($gitHubAnsweredNotFound->getPrevious())
        ->toBe($exception);
});
