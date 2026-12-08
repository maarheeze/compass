<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;
use Maarheeze\Compass\Collector\Drivers\GitHub\WorkflowRunsQuery;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\WorkflowRuns\CollectedWorkflowRun;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunOutcome;
use Webmozart\Assert\Assert;

test('failed workflow runs asks for the runs of the repository with each outcome since the start of the window', function (): void {
    $organisation = fake()->slug();
    $repositoryName = fake()->slug();
    $since = CarbonImmutable::parse(fake()->iso8601());
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['total_count' => 0, 'workflow_runs' => []])]);

    $workflowRunsQuery = new WorkflowRunsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    $workflowRunsQuery->failedWorkflowRuns($repositoryName, $since);

    $requestedOutcomes = $http
        ->recorded()
        ->map(static function (array $recordedRequestAndResponse) use ($organisation, $repositoryName, $since): ?string {
            $request = $recordedRequestAndResponse[0];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            if (
                !str_starts_with($request->url(), sprintf('https://api.github.com/repos/%s/%s/actions/runs?', $organisation, $repositoryName))
                || $query['created'] !== sprintf('>=%s', $since->toIso8601ZuluString())
            ) {
                return null;
            }

            return Assert::string($query['status']);
        })
        ->all();

    expect($requestedOutcomes)
        ->toEqualCanonicalizing(['failure', 'startup_failure', 'timed_out']);
});

test('failed workflow runs are the runs github lists with their workflow, outcome, start and link', function (): void {
    $workflowPath = sprintf('.github/workflows/%s.yml', fake()->slug());
    $createdAt = CarbonImmutable::parse(fake()->iso8601());
    $url = fake()->url();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(static function (HttpRequest $request) use ($createdAt, $url, $workflowPath) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if ($query['status'] !== WorkflowRunOutcome::TIMED_OUT->value) {
            return HttpFactory::response(['total_count' => 0, 'workflow_runs' => []]);
        }

        return HttpFactory::response([
            'total_count' => 1,
            'workflow_runs' => [
                [
                    'path' => $workflowPath,
                    'conclusion' => 'timed_out',
                    'created_at' => $createdAt->toIso8601ZuluString(),
                    'html_url' => $url,
                ],
            ],
        ]);
    });

    $workflowRunsQuery = new WorkflowRunsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $failedWorkflowRuns = $workflowRunsQuery->failedWorkflowRuns(fake()->slug(), CarbonImmutable::parse(fake()->iso8601()));

    expect($failedWorkflowRuns->sole())
        ->toEqual(new CollectedWorkflowRun(
            $workflowPath,
            WorkflowRunOutcome::TIMED_OUT,
            CarbonImmutable::parse($createdAt->toIso8601ZuluString()),
            $url,
        ));
});

test('failed workflow runs asks for the next page while a page is full', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(static function (HttpRequest $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if ($query['status'] !== WorkflowRunOutcome::FAILURE->value || $query['page'] !== '1') {
            return HttpFactory::response(['total_count' => 100, 'workflow_runs' => []]);
        }

        return HttpFactory::response([
            'total_count' => 100,
            'workflow_runs' => array_fill(0, 100, [
                'path' => sprintf('.github/workflows/%s.yml', fake()->slug()),
                'conclusion' => 'failure',
                'created_at' => CarbonImmutable::parse(fake()->iso8601())->toIso8601ZuluString(),
                'html_url' => fake()->url(),
            ]),
        ]);
    });

    $workflowRunsQuery = new WorkflowRunsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 1000)),
        ),
        fake()->slug(),
    );
    $workflowRunsQuery->failedWorkflowRuns(fake()->slug(), CarbonImmutable::parse(fake()->iso8601()));

    $http->assertSent(static function (HttpRequest $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query['status'] === WorkflowRunOutcome::FAILURE->value && $query['page'] === '2';
    });
});
