<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Arr;
use Maarheeze\Compass\Collector\Composer\ComposerFilesCollector;
use Maarheeze\Compass\Collector\Dependabot\DependabotFilesCollector;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesCollector;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssuesCollector;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Collector\PullRequests\PullRequestsCollector;
use Maarheeze\Compass\Collector\Repositories\RepositoriesCollector;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorsCollector;
use Maarheeze\Compass\Collector\SiteDomains\SiteDomainsCollector;
use Maarheeze\Compass\Collector\SiteProcesses\SiteProcessesCollector;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteClient;
use Maarheeze\Compass\Collector\Sites\SitesCollector;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

test('a github source collects the repositories of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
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
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, RepositoriesCollector::class)
        ->repositories()
        ->current();

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return Arr::get($request->data(), 'variables.organisation') === $organisation
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source collects the issues of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, IssuesCollector::class)
        ->issues()
        ->current();

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), 'https://api.github.com/search/issues?')
            && str_starts_with(Assert::string($request['q']), sprintf('org:%s ', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source maps the issue types of its config', function (): void {
    $source = fake()->slug();
    $issueTypeName = fake()->word();
    $issueType = Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class);
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'issue_types' => [$issueTypeName => $issueType],
        ],
    ]);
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
                        'type' => ['name' => $issueTypeName],
                        'issue_field_values' => [],
                        'html_url' => fake()->url(),
                        'user' => null,
                        'created_at' => fake()->iso8601(),
                        'assignees' => [],
                    ],
                ],
            ]),
        ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $collectedIssues = $sourceDrivers->collector($source, IssuesCollector::class)
        ->issues()
        ->current();

    expect($collectedIssues->sole()->type)
        ->toBe($issueType);
});

test('a github source maps the issue priorities of its config', function (): void {
    $source = fake()->slug();
    $issueFieldName = fake()->word();
    $optionName = fake()->word();
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'issue_priorities' => [
                'field' => $issueFieldName,
                'options' => [$optionName => $issuePriority],
            ],
        ],
    ]);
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

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $collectedIssues = $sourceDrivers->collector($source, IssuesCollector::class)
        ->issues()
        ->current();

    expect($collectedIssues->sole()->priority)
        ->toBe($issuePriority);
});

test('a github source collects the pull requests of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['incomplete_results' => false, 'items' => []])]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, PullRequestsCollector::class)
        ->pullRequests()
        ->current();

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), 'https://api.github.com/search/issues?')
            && str_starts_with(Assert::string($request['q']), sprintf('org:%s ', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source reads the composer files of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'content' => base64_encode(fake()->text()),
            'encoding' => 'base64',
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, ComposerFilesCollector::class)->content(fake()->slug(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://api.github.com/repos/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source reads the dependabot files of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'content' => base64_encode(fake()->text()),
            'encoding' => 'base64',
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, DependabotFilesCollector::class)->content(fake()->slug(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://api.github.com/repos/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source collects the dependabot security updates of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['enabled' => true, 'paused' => false])]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, DependabotSecurityUpdatesCollector::class)->dependabotSecurityUpdates(fake()->slug());

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://api.github.com/repos/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a github source with an app collects with the token of its installation', function (): void {
    $source = fake()->slug();
    $installationId = fake()->numerify('########');
    $installationToken = fake()->sha1();
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'app_id' => fake()->numerify('######'),
            'installation_id' => $installationId,
            'private_key' => $privateKeyAsString,
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        sprintf('api.github.com/app/installations/%s/access_tokens', $installationId) => HttpFactory::response([
            'token' => $installationToken,
            'expires_at' => CarbonImmutable::now()->addHour()->toIso8601ZuluString(),
        ], 201),
        '*' => HttpFactory::response(['enabled' => true, 'paused' => false]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, DependabotSecurityUpdatesCollector::class)->dependabotSecurityUpdates(fake()->slug());

    $http->assertSent(static function (HttpRequest $request) use ($installationToken): bool {
        return str_contains($request->url(), '/automated-security-fixes')
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $installationToken));
    });
});

test('a github source with a setting it needs missing or unset is refused', function (array $sourceConfig): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => $sourceConfig]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, RepositoriesCollector::class);
})->throws(InvalidArgumentException::class)->with([
    'without an organisation' => [
        function (): array {
            return [
                'driver' => 'github',
                'token' => fake()->sha1(),
                'requests_per_minute' => fake()->numberBetween(10, 100),
            ];
        },
    ],
    'with an unset token' => [
        function (): array {
            return [
                'driver' => 'github',
                'organisation' => fake()->slug(),
                'token' => null,
                'requests_per_minute' => fake()->numberBetween(10, 100),
            ];
        },
    ],
    'without requests per minute' => [
        function (): array {
            return [
                'driver' => 'github',
                'organisation' => fake()->slug(),
                'token' => fake()->sha1(),
            ];
        },
    ],
    'with an app without an installation id' => [
        function (): array {
            return [
                'driver' => 'github',
                'organisation' => fake()->slug(),
                'app_id' => fake()->numerify('######'),
                'private_key' => fake()->sha1(),
                'requests_per_minute' => fake()->numberBetween(10, 100),
            ];
        },
    ],
    'with an app without a private key' => [
        function (): array {
            return [
                'driver' => 'github',
                'organisation' => fake()->slug(),
                'app_id' => fake()->numerify('######'),
                'installation_id' => fake()->numerify('########'),
                'requests_per_minute' => fake()->numberBetween(10, 100),
            ];
        },
    ],
]);

test('a forge source collects the sites of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, SitesCollector::class)
        ->sites()
        ->current();

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://forge.laravel.com/api/orgs/%s/sites?', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a forge source collects the domains of a site of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $site = Site::factory()->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, SiteDomainsCollector::class)->siteDomains($site);

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://forge.laravel.com/api/orgs/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a forge source collects the processes of a site of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $site = Site::factory()->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, SiteProcessesCollector::class)->siteProcesses($site);

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://forge.laravel.com/api/orgs/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a forge source collects the monitors of a server of its organisation with its token', function (): void {
    $source = fake()->slug();
    $organisation = fake()->slug();
    $token = fake()->sha1();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => $organisation,
            'token' => $token,
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $server = Server::factory()->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, ServerMonitorsCollector::class)->serverMonitors($server);

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $token): bool {
        return str_starts_with($request->url(), sprintf('https://forge.laravel.com/api/orgs/%s/', $organisation))
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $token));
    });
});

test('a forge source with a setting it needs missing or unset is refused', function (array $sourceConfig): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => $sourceConfig]);

    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->collector($source, SitesCollector::class);
})->throws(InvalidArgumentException::class)->with([
    'without an organisation' => [
        function (): array {
            return [
                'driver' => 'forge',
                'token' => fake()->sha1(),
                'requests_per_minute' => fake()->numberBetween(10, 100),
                'server_pattern' => '/.*/',
            ];
        },
    ],
    'with an unset token' => [
        function (): array {
            return [
                'driver' => 'forge',
                'organisation' => fake()->slug(),
                'token' => null,
                'requests_per_minute' => fake()->numberBetween(10, 100),
                'server_pattern' => '/.*/',
            ];
        },
    ],
    'without requests per minute' => [
        function (): array {
            return [
                'driver' => 'forge',
                'organisation' => fake()->slug(),
                'token' => fake()->sha1(),
                'server_pattern' => '/.*/',
            ];
        },
    ],
    'without a server pattern' => [
        function (): array {
            return [
                'driver' => 'forge',
                'organisation' => fake()->slug(),
                'token' => fake()->sha1(),
                'requests_per_minute' => fake()->numberBetween(10, 100),
            ];
        },
    ],
]);

test('the site client asks a site for its report at the default path of the client', function (): void {
    $defaultPath = sprintf('/%s', fake()->slug());
    $this->setConfiguration('compass.client.default_path', $defaultPath);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteClient = $this->application()->make(SiteClient::class);
    $siteClient->post(SiteReport::factory()->create(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($defaultPath): bool {
        return str_ends_with($request->url(), $defaultPath);
    });
});
