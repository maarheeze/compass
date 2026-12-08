<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\CollectedDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\Drivers\GitHub\DependabotSecurityUpdatesQuery;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubQueryFailed;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;

test('dependabot security updates request the automated security fixes of the repository', function (): void {
    $organisation = fake()->slug();
    $repositoryName = fake()->slug();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['enabled' => true, 'paused' => false])]);

    $dependabotSecurityUpdatesQuery = new DependabotSecurityUpdatesQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    $dependabotSecurityUpdatesQuery->dependabotSecurityUpdates($repositoryName);

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $repositoryName): bool {
        return $request->url() === sprintf(
            'https://api.github.com/repos/%s/%s/automated-security-fixes',
            $organisation,
            $repositoryName,
        );
    });
});

test('dependabot security updates have the state github answers', function (
    bool $enabled,
    bool $paused,
    DependabotSecurityUpdatesState $dependabotSecurityUpdatesState,
): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['enabled' => $enabled, 'paused' => $paused])]);

    $dependabotSecurityUpdatesQuery = new DependabotSecurityUpdatesQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedDependabotSecurityUpdates = $dependabotSecurityUpdatesQuery->dependabotSecurityUpdates(fake()->slug());

    expect($collectedDependabotSecurityUpdates)
        ->toEqual(new CollectedDependabotSecurityUpdates($dependabotSecurityUpdatesState));
})->with([
    'enabled' => [true, false, DependabotSecurityUpdatesState::ENABLED],
    'paused' => [true, true, DependabotSecurityUpdatesState::PAUSED],
    'disabled' => [false, false, DependabotSecurityUpdatesState::DISABLED],
    'disabled while paused' => [false, true, DependabotSecurityUpdatesState::DISABLED],
]);

test('dependabot security updates are disabled when github answers that dependabot is not enabled', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $dependabotSecurityUpdatesQuery = new DependabotSecurityUpdatesQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedDependabotSecurityUpdates = $dependabotSecurityUpdatesQuery->dependabotSecurityUpdates(fake()->slug());

    expect($collectedDependabotSecurityUpdates)
        ->toEqual(new CollectedDependabotSecurityUpdates(DependabotSecurityUpdatesState::DISABLED));
});

test('dependabot security updates throws when github fails otherwise', function (int $status): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, $status)]);

    $dependabotSecurityUpdatesQuery = new DependabotSecurityUpdatesQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $dependabotSecurityUpdatesQuery->dependabotSecurityUpdates(fake()->slug());
})->throws(GitHubQueryFailed::class)->with([
    'forbidden' => [403],
    'server error' => [500],
]);
