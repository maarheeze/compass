<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collections\CollectedIssueCollection;
use Maarheeze\Compass\Collections\CollectedPullRequestCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubQueryFailed;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubSearchIncomplete;
use Maarheeze\Compass\Collector\Drivers\GitHub\IssuesAndPullRequestsQuery;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\Issues\CollectedIssue;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssuePriorityMapping;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Collector\Issues\IssueTypeMapping;
use Maarheeze\Compass\Collector\PullRequests\CollectedPullRequest;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Tests\Fixtures\CollectedIssueFactory;
use Maarheeze\Compass\Tests\Fixtures\CollectedPullRequestFactory;
use Webmozart\Assert\Assert;

test('issues search the open issues of the unarchived repositories, oldest first', function (): void {
    $organisation = fake()->slug();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    iterator_to_array($issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping));

    $http->assertSent(static function (HttpRequest $request) use ($organisation): bool {
        return str_starts_with($request->url(), 'https://api.github.com/search/issues?')
            && $request['q'] === sprintf('org:%s is:issue is:open archived:false', $organisation)
            && $request['sort'] === 'created'
            && $request['order'] === 'asc'
            && $request['per_page'] === '100';
    });
});

test('pull requests search the open pull requests of the unarchived repositories, oldest first', function (): void {
    $organisation = fake()->slug();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    iterator_to_array($issuesAndPullRequestsQuery->pullRequests());

    $http->assertSent(static function (HttpRequest $request) use ($organisation): bool {
        return str_starts_with($request->url(), 'https://api.github.com/search/issues?')
            && $request['q'] === sprintf('org:%s is:pr is:open archived:false', $organisation)
            && $request['sort'] === 'created'
            && $request['order'] === 'asc'
            && $request['per_page'] === '100';
    });
});

test('issues continue a full page from the creation date of its last issue', function (): void {
    $itemResponses = [];

    for ($itemIndex = 0; $itemIndex < 100; $itemIndex++) {
        $itemResponses[] = [
            'node_id' => fake()->unique()->sha1(),
            'repository_url' => fake()->url(),
            'number' => fake()->numberBetween(1, 9999),
            'title' => fake()->sentence(),
            'type' => null,
            'issue_field_values' => [],
            'html_url' => fake()->url(),
            'user' => null,
            'created_at' => fake()->iso8601(),
            'assignees' => [],
        ];
    }

    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push(['incomplete_results' => false, 'items' => $itemResponses]);
    $responseSequence->push(['incomplete_results' => false, 'items' => []]);
    $http->fake(['*' => $responseSequence]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping));

    $lastCreatedAt = $itemResponses[99]['created_at'];
    $http->assertSent(static function (HttpRequest $request) use ($lastCreatedAt): bool {
        return str_contains(Assert::string($request['q']), sprintf('created:>=%s', $lastCreatedAt));
    });
});

test('issues leave out the issues already collected at the date they continue from', function (): void {
    $lastCreatedAt = fake()->iso8601();
    $itemResponses = [];

    for ($itemIndex = 0; $itemIndex < 100; $itemIndex++) {
        $itemResponses[] = [
            'node_id' => fake()->unique()->sha1(),
            'repository_url' => fake()->url(),
            'number' => fake()->numberBetween(1, 9999),
            'title' => fake()->sentence(),
            'type' => null,
            'issue_field_values' => [],
            'html_url' => fake()->url(),
            'user' => null,
            'created_at' => $lastCreatedAt,
            'assignees' => [],
        ];
    }

    $unseenItemResponse = [
        'node_id' => fake()->unique()->sha1(),
        'repository_url' => fake()->url(),
        'number' => fake()->numberBetween(1, 9999),
        'title' => fake()->sentence(),
        'type' => null,
        'issue_field_values' => [],
        'html_url' => fake()->url(),
        'user' => null,
        'created_at' => $lastCreatedAt,
        'assignees' => [],
    ];

    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push(['incomplete_results' => false, 'items' => $itemResponses]);
    $responseSequence->push(['incomplete_results' => false, 'items' => [$itemResponses[99], $unseenItemResponse]]);
    $http->fake(['*' => $responseSequence]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssuesPerPage = iterator_to_array($issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping));

    expect($collectedIssuesPerPage[1]->sole()->externalId)
        ->toBe($unseenItemResponse['node_id']);
});

test('issues keep leaving out the issues seen at the date they continue from across pages', function (): void {
    $lastCreatedAt = fake()->iso8601();
    $firstItemResponses = [];
    $secondItemResponses = [];

    for ($itemIndex = 0; $itemIndex < 100; $itemIndex++) {
        $firstItemResponses[] = [
            'node_id' => fake()->unique()->sha1(),
            'repository_url' => fake()->url(),
            'number' => fake()->numberBetween(1, 9999),
            'title' => fake()->sentence(),
            'type' => null,
            'issue_field_values' => [],
            'html_url' => fake()->url(),
            'user' => null,
            'created_at' => $lastCreatedAt,
            'assignees' => [],
        ];
        $secondItemResponses[] = [
            'node_id' => fake()->unique()->sha1(),
            'repository_url' => fake()->url(),
            'number' => fake()->numberBetween(1, 9999),
            'title' => fake()->sentence(),
            'type' => null,
            'issue_field_values' => [],
            'html_url' => fake()->url(),
            'user' => null,
            'created_at' => $lastCreatedAt,
            'assignees' => [],
        ];
    }

    $unseenItemResponse = [
        'node_id' => fake()->unique()->sha1(),
        'repository_url' => fake()->url(),
        'number' => fake()->numberBetween(1, 9999),
        'title' => fake()->sentence(),
        'type' => null,
        'issue_field_values' => [],
        'html_url' => fake()->url(),
        'user' => null,
        'created_at' => $lastCreatedAt,
        'assignees' => [],
    ];

    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push(['incomplete_results' => false, 'items' => $firstItemResponses]);
    $responseSequence->push(['incomplete_results' => false, 'items' => $secondItemResponses]);
    $responseSequence->push([
        'incomplete_results' => false,
        'items' => [$firstItemResponses[0], $secondItemResponses[0], $unseenItemResponse],
    ]);
    $http->fake(['*' => $responseSequence]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssuesPerPage = iterator_to_array($issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping));

    expect($collectedIssuesPerPage[2]->sole()->externalId)
        ->toBe($unseenItemResponse['node_id']);
});

test('issues end with a page that is not full', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping));

    $http->assertSentCount(1);
});

test('issues hold the collected issues in the response', function (): void {
    $collectedIssue = CollectedIssueFactory::make();
    $issueTypeName = fake()->word();
    $issueFieldName = fake()->word();
    $optionName = fake()->word();
    $number = fake()->numberBetween(1, 9999);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => $collectedIssue->externalId,
                        'repository_url' => sprintf(
                            'https://api.github.com/repos/%s',
                            $collectedIssue->repositoryLookupKey,
                        ),
                        'number' => $number,
                        'title' => $collectedIssue->title,
                        'type' => ['name' => $issueTypeName],
                        'issue_field_values' => [
                            [
                                'issue_field_name' => $issueFieldName,
                                'data_type' => 'single_select',
                                'value' => fake()->randomNumber(),
                                'single_select_option' => ['name' => $optionName],
                            ],
                        ],
                        'html_url' => $collectedIssue->sourceUrl,
                        'user' => [
                            'login' => $collectedIssue->authorLogin,
                        ],
                        'created_at' => $collectedIssue->openedAt->toIso8601String(),
                        'assignees' => [
                            [
                                'login' => $collectedIssue->assignees->sole()->login,
                                'avatar_url' => $collectedIssue->assignees->sole()->avatarUrl,
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), [
        'issue_types' => [$issueTypeName => $collectedIssue->type],
    ]));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => $issueFieldName,
            'options' => [$optionName => $collectedIssue->priority],
        ],
    ]));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssues = $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();

    expect($collectedIssues)
        ->toEqual(new CollectedIssueCollection([
            new CollectedIssue(
                $collectedIssue->externalId,
                $collectedIssue->repositoryLookupKey,
                sprintf('%s#%d', $collectedIssue->repositoryLookupKey, $number),
                $collectedIssue->title,
                $collectedIssue->type,
                $collectedIssue->priority,
                $collectedIssue->sourceUrl,
                $collectedIssue->authorLogin,
                $collectedIssue->openedAt,
                $collectedIssue->assignees,
            ),
        ]));
});

test('pull requests hold the collected pull requests in the response', function (): void {
    $collectedPullRequest = CollectedPullRequestFactory::make();
    $number = fake()->numberBetween(1, 9999);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => $collectedPullRequest->externalId,
                        'repository_url' => sprintf(
                            'https://api.github.com/repos/%s',
                            $collectedPullRequest->repositoryLookupKey,
                        ),
                        'number' => $number,
                        'title' => $collectedPullRequest->title,
                        'html_url' => $collectedPullRequest->sourceUrl,
                        'user' => [
                            'login' => $collectedPullRequest->authorLogin,
                        ],
                        'draft' => $collectedPullRequest->isDraft,
                        'created_at' => $collectedPullRequest->openedAt->toIso8601String(),
                        'assignees' => [
                            [
                                'login' => $collectedPullRequest->assignees->sole()->login,
                                'avatar_url' => $collectedPullRequest->assignees->sole()->avatarUrl,
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedPullRequests = $issuesAndPullRequestsQuery->pullRequests()->current();

    expect($collectedPullRequests)
        ->toEqual(new CollectedPullRequestCollection([
            new CollectedPullRequest(
                $collectedPullRequest->externalId,
                $collectedPullRequest->repositoryLookupKey,
                sprintf('%s#%d', $collectedPullRequest->repositoryLookupKey, $number),
                $collectedPullRequest->title,
                $collectedPullRequest->sourceUrl,
                $collectedPullRequest->authorLogin,
                $collectedPullRequest->isDraft,
                $collectedPullRequest->openedAt,
                $collectedPullRequest->assignees,
            ),
        ]));
});

test('issues hold no author login for an issue without a user', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => fake()->sha1(),
                        'repository_url' => fake()->url(),
                        'number' => fake()->numberBetween(1, 9999),
                        'title' => fake()->sentence(),
                        'type' => null,
                        'issue_field_values' => [],
                        'html_url' => fake()->url(),
                        'user' => null,
                        'created_at' => fake()->iso8601(),
                        'assignees' => [],
                    ],
                ],
            ]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssues = $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();

    expect($collectedIssues->sole()->authorLogin)
        ->toBeNull();
});

test('issues hold no type for an issue without a type', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => fake()->sha1(),
                        'repository_url' => fake()->url(),
                        'number' => fake()->numberBetween(1, 9999),
                        'title' => fake()->sentence(),
                        'type' => null,
                        'issue_field_values' => [],
                        'html_url' => fake()->url(),
                        'user' => null,
                        'created_at' => fake()->iso8601(),
                        'assignees' => [],
                    ],
                ],
            ]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), [
        'issue_types' => [fake()->word() => Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class)],
    ]));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssues = $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();

    expect($collectedIssues->sole()->type)
        ->toBeNull();
});

test('issues hold the priority of the priority field among the field values of the issue', function (): void {
    $issueFieldName = fake()->unique()->word();
    $optionName = fake()->word();
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => fake()->sha1(),
                        'repository_url' => fake()->url(),
                        'number' => fake()->numberBetween(1, 9999),
                        'title' => fake()->sentence(),
                        'type' => null,
                        'issue_field_values' => [
                            [
                                'issue_field_name' => fake()->unique()->word(),
                                'data_type' => 'single_select',
                                'value' => fake()->randomNumber(),
                                'single_select_option' => ['name' => $optionName],
                            ],
                            [
                                'issue_field_name' => $issueFieldName,
                                'data_type' => 'single_select',
                                'value' => fake()->randomNumber(),
                                'single_select_option' => ['name' => $optionName],
                            ],
                        ],
                        'html_url' => fake()->url(),
                        'user' => null,
                        'created_at' => fake()->iso8601(),
                        'assignees' => [],
                    ],
                ],
            ]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => $issueFieldName,
            'options' => [$optionName => $issuePriority],
        ],
    ]));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssues = $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();

    expect($collectedIssues->sole()->priority)
        ->toBe($issuePriority);
});

test('issues hold no priority for a value of the priority field that is not a single select', function (): void {
    $issueFieldName = fake()->word();
    $optionName = fake()->word();
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'incomplete_results' => false,
                'items' => [
                    [
                        'node_id' => fake()->sha1(),
                        'repository_url' => fake()->url(),
                        'number' => fake()->numberBetween(1, 9999),
                        'title' => fake()->sentence(),
                        'type' => null,
                        'issue_field_values' => [
                            [
                                'issue_field_name' => $issueFieldName,
                                'data_type' => fake()->randomElement(['text', 'multi_select', 'number', 'date']),
                                'value' => $optionName,
                            ],
                        ],
                        'html_url' => fake()->url(),
                        'user' => null,
                        'created_at' => fake()->iso8601(),
                        'assignees' => [],
                    ],
                ],
            ]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => $issueFieldName,
            'options' => [$optionName => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)],
        ],
    ]));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedIssues = $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();

    expect($collectedIssues->sole()->priority)
        ->toBeNull();
});

test('issues throw with github search incomplete behind it when github could not search everything', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response(['incomplete_results' => true, 'items' => []]),
        ]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );

    expect(static function () use ($issuesAndPullRequestsQuery, $issueTypeMapping, $issuePriorityMapping): void {
        $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();
    })->toThrow(static function (GitHubQueryFailed $gitHubQueryFailed): void {
        expect($gitHubQueryFailed->getPrevious())
            ->toBeInstanceOf(GitHubSearchIncomplete::class);
    });
});

test('issues throw when github refuses the request', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 401)]);

    $issueTypeMapping = new IssueTypeMapping(new SourceConfig(fake()->slug(), []));
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));
    $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery(
        $this->application()->make(CollectorLogger::class),
        new GitHubClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $issuesAndPullRequestsQuery->issues($issueTypeMapping, $issuePriorityMapping)->current();
})->throws(GitHubQueryFailed::class);
