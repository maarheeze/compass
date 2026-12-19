<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collections\CollectedIssueCollection;
use Maarheeze\Compass\Collections\CollectedPullRequestCollection;
use Maarheeze\Compass\Collections\CollectedRepositoryCollection;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\CollectedDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubDriver;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\Issues\IssuePriorityMapping;
use Maarheeze\Compass\Collector\Issues\IssueTypeMapping;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\SourceConfig;

test('content is the content of the file at its version', function (): void {
    $text = fake()->text();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'content' => base64_encode($text),
            'encoding' => 'base64',
        ]),
    ]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );

    expect($gitHubDriver->content(fake()->slug(), fake()->sha1()))
        ->toBe($text);
});

test('content throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $gitHubDriver->content(fake()->slug(), fake()->sha1());
})->throws(CollectingFailed::class);

test('issues yields the collected issues of each page', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $collectedIssuesPerPage = iterator_to_array($gitHubDriver->issues());

    expect($collectedIssuesPerPage)
        ->toEqual([new CollectedIssueCollection()]);
});

test('issues throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    iterator_to_array($gitHubDriver->issues());
})->throws(CollectingFailed::class);

test('pull requests yields the collected pull requests of each page', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $collectedPullRequestsPerPage = iterator_to_array($gitHubDriver->pullRequests());

    expect($collectedPullRequestsPerPage)
        ->toEqual([new CollectedPullRequestCollection()]);
});

test('pull requests throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    iterator_to_array($gitHubDriver->pullRequests());
})->throws(CollectingFailed::class);

test('repositories yields the collected repositories of each page', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push([
        'data' => [
            'organization' => [
                'repositories' => [
                    'pageInfo' => [
                        'hasNextPage' => true,
                        'endCursor' => fake()->sha1(),
                    ],
                    'nodes' => [],
                ],
            ],
        ],
    ]);
    $responseSequence->push([
        'data' => [
            'organization' => [
                'repositories' => [
                    'pageInfo' => [
                        'hasNextPage' => false,
                        'endCursor' => null,
                    ],
                    'nodes' => [],
                ],
            ],
        ],
    ]);
    $http->fake(['*' => $responseSequence]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $collectedRepositoriesPerPage = iterator_to_array($gitHubDriver->repositories());

    expect($collectedRepositoriesPerPage)
        ->toEqual([new CollectedRepositoryCollection(), new CollectedRepositoryCollection()]);
});

test('repositories throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    iterator_to_array($gitHubDriver->repositories());
})->throws(CollectingFailed::class);

test('failed workflow runs are the failed runs github lists for the repository', function (): void {
    $url = fake()->url();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'total_count' => 1,
        'workflow_runs' => [
            [
                'path' => sprintf('.github/workflows/%s.yml', fake()->slug()),
                'conclusion' => 'failure',
                'created_at' => CarbonImmutable::parse(fake()->iso8601())->toIso8601ZuluString(),
                'html_url' => $url,
            ],
        ],
    ]),
    ]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $failedWorkflowRuns = $gitHubDriver->failedWorkflowRuns(fake()->slug(), CarbonImmutable::parse(fake()->iso8601()));

    $failedWorkflowRunUrls = $failedWorkflowRuns
        ->pluck('url')
        ->unique()
        ->all();

    expect($failedWorkflowRunUrls)
        ->toBe([$url]);
});

test('failed workflow runs throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $gitHubDriver->failedWorkflowRuns(fake()->slug(), CarbonImmutable::parse(fake()->iso8601()));
})->throws(CollectingFailed::class);

test('security alerts yields the collected security alerts of each page', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([])]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $collectedSecurityAlertsPerPage = iterator_to_array($gitHubDriver->securityAlerts());

    expect($collectedSecurityAlertsPerPage)
        ->toEqual([new CollectedSecurityAlertCollection()]);
});

test('security alerts throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    iterator_to_array($gitHubDriver->securityAlerts());
})->throws(CollectingFailed::class);

test('dependabot security updates are the state github answers for the repository', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['enabled' => true, 'paused' => false])]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $collectedDependabotSecurityUpdates = $gitHubDriver->dependabotSecurityUpdates(fake()->slug());

    expect($collectedDependabotSecurityUpdates)
        ->toEqual(new CollectedDependabotSecurityUpdates(DependabotSecurityUpdatesState::ENABLED));
});

test('dependabot security updates throws collecting failed when github fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $gitHubDriver = new GitHubDriver(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        new IssueTypeMapping(new SourceConfig(fake()->slug(), [])),
        new IssuePriorityMapping(new SourceConfig(fake()->slug(), [])),
    );
    $gitHubDriver->dependabotSecurityUpdates(fake()->slug());
})->throws(CollectingFailed::class);
