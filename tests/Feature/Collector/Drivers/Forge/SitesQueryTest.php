<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeClient;
use Maarheeze\Compass\Collector\Drivers\Forge\SitesQuery;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\Sites\CollectedDeployment;
use Maarheeze\Compass\Collector\Sites\CollectedSite;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Tests\Fixtures\CollectedSiteFactory;
use Webmozart\Assert\Assert;

test('pages request the sites of the forge organisation', function (): void {
    $organisation = fake()->slug();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    $sitesQuery->pages()->current();

    $http->assertSent(static function (HttpRequest $request) use ($organisation): bool {
        return str_starts_with($request->url(), sprintf('https://forge.laravel.com/api/orgs/%s/sites?', $organisation));
    });
});

test('pages request the next page with their server and latest deployment from the cursor of the page before it', function (): void {
    $nextCursor = fake()->sha1();

    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => $nextCursor,
        ],
    ]);
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => null,
        ],
    ]);
    $http->fake(['*' => $responseSequence]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($sitesQuery->pages());

    $http->assertSent(static function (HttpRequest $request) use ($nextCursor): bool {
        return $request->data() === [
            'include' => 'server,latestDeployment',
            'page[size]' => 100,
            'page[cursor]' => $nextCursor,
        ];
    });
});

test('pages hold the collected sites in the response', function (): void {
    $collectedSite = CollectedSiteFactory::withDeploymentStatus(DeploymentStatus::SUCCEEDED);
    $latestDeployment = Assert::isInstanceOf($collectedSite->latestDeployment, CollectedDeployment::class);
    $organisation = fake()->slug();
    $serverSlug = fake()->slug();
    $ubuntuVersion = fake()->numerify('##.04');
    $deploymentId = fake()->numerify('####');
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [
                [
                    'id' => $collectedSite->externalId,
                    'type' => 'sites',
                    'attributes' => [
                        'name' => $collectedSite->name,
                        'url' => $collectedSite->url,
                        'status' => fake()->slug(),
                        'php_version' => sprintf('PHP %s', $collectedSite->phpVersion),
                        'quick_deploy' => $collectedSite->autoDeploy,
                        'repository' => [
                            'url' => $collectedSite->repositoryUrl,
                            'branch' => $collectedSite->repositoryBranch,
                        ],
                    ],
                    'relationships' => [
                        'server' => [
                            'data' => [
                                'type' => 'servers',
                                'id' => $collectedSite->serverExternalId,
                            ],
                        ],
                        'latestDeployment' => [
                            'data' => [
                                'type' => 'deployments',
                                'id' => $deploymentId,
                            ],
                        ],
                    ],
                ],
            ],
            'included' => [
                [
                    'id' => $collectedSite->serverExternalId,
                    'type' => 'servers',
                    'attributes' => [
                        'slug' => $serverSlug,
                        'name' => $collectedSite->serverName,
                        'ip_address' => $collectedSite->serverIpAddress,
                        'ubuntu_version' => $ubuntuVersion,
                    ],
                ],
                [
                    'id' => $deploymentId,
                    'type' => 'deployments',
                    'attributes' => [
                        'commit' => [
                            'hash' => $latestDeployment->commitHash,
                            'message' => fake()->sentence(),
                        ],
                        'status' => 'finished',
                        'started_at' => $latestDeployment->startedAt->toIso8601String(),
                        'ended_at' => $latestDeployment->endedAt?->toIso8601String(),
                    ],
                ],
            ],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    $sitesQueryResult = $sitesQuery->pages()->current();

    expect($sitesQueryResult->collectedSites)
        ->toEqual(new CollectedSiteCollection([
            new CollectedSite(
                $collectedSite->externalId,
                $collectedSite->name,
                $collectedSite->url,
                sprintf('https://forge.laravel.com/%s/%s/%s', $organisation, $serverSlug, $collectedSite->externalId),
                $collectedSite->phpVersion,
                $collectedSite->repositoryUrl,
                $collectedSite->repositoryBranch,
                $collectedSite->autoDeploy,
                $collectedSite->serverExternalId,
                $collectedSite->serverName,
                $collectedSite->serverIpAddress,
                sprintf('Ubuntu %s', $ubuntuVersion),
                $latestDeployment,
            ),
        ]));
});

test('pages map the deployment status of forge to the deployment status of the collected site', function (
    string $forgeDeploymentStatus,
    DeploymentStatus $deploymentStatus,
): void {
    $serverId = fake()->numerify('####');
    $deploymentId = fake()->numerify('####');
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('#######'),
                        'type' => 'sites',
                        'attributes' => [
                            'name' => fake()->domainName(),
                            'url' => fake()->url(),
                            'status' => fake()->slug(),
                            'php_version' => null,
                            'quick_deploy' => null,
                            'repository' => [
                                'url' => null,
                                'branch' => null,
                            ],
                        ],
                        'relationships' => [
                            'server' => [
                                'data' => [
                                    'type' => 'servers',
                                    'id' => $serverId,
                                ],
                            ],
                            'latestDeployment' => [
                                'data' => [
                                    'type' => 'deployments',
                                    'id' => $deploymentId,
                                ],
                            ],
                        ],
                    ],
                ],
                'included' => [
                    [
                        'id' => $serverId,
                        'type' => 'servers',
                        'attributes' => [
                            'slug' => fake()->slug(),
                            'name' => fake()->slug(),
                            'ip_address' => fake()->ipv4(),
                            'ubuntu_version' => null,
                        ],
                    ],
                    [
                        'id' => $deploymentId,
                        'type' => 'deployments',
                        'attributes' => [
                            'commit' => [
                                'hash' => fake()->sha1(),
                                'message' => fake()->sentence(),
                            ],
                            'status' => $forgeDeploymentStatus,
                            'started_at' => fake()->iso8601(),
                            'ended_at' => null,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $sitesQueryResult = $sitesQuery->pages()->current();

    expect($sitesQueryResult->collectedSites->sole()->latestDeployment?->status)
        ->toBe($deploymentStatus);
})->with([
    'pending' => ['pending', DeploymentStatus::QUEUED],
    'queued' => ['queued', DeploymentStatus::QUEUED],
    'deploying' => ['deploying', DeploymentStatus::RUNNING],
    'finished' => ['finished', DeploymentStatus::SUCCEEDED],
    'failed' => ['failed', DeploymentStatus::FAILED],
    'failed build' => ['failed-build', DeploymentStatus::FAILED],
    'cancelled' => ['cancelled', DeploymentStatus::CANCELLED],
]);

test('pages hold no deployment for a site that was never deployed', function (): void {
    $serverId = fake()->numerify('####');
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('#######'),
                        'type' => 'sites',
                        'attributes' => [
                            'name' => fake()->domainName(),
                            'url' => fake()->url(),
                            'status' => 'never-deployed',
                            'php_version' => null,
                            'quick_deploy' => null,
                            'repository' => [
                                'url' => null,
                                'branch' => null,
                            ],
                        ],
                        'relationships' => [
                            'server' => [
                                'data' => [
                                    'type' => 'servers',
                                    'id' => $serverId,
                                ],
                            ],
                            'latestDeployment' => [
                                'data' => null,
                            ],
                        ],
                    ],
                ],
                'included' => [
                    [
                        'id' => $serverId,
                        'type' => 'servers',
                        'attributes' => [
                            'slug' => fake()->slug(),
                            'name' => fake()->slug(),
                            'ip_address' => fake()->ipv4(),
                            'ubuntu_version' => null,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedSite = $sitesQuery->pages()
        ->current()
        ->collectedSites
        ->sole();

    expect($collectedSite->latestDeployment)
        ->toBeNull();
});

test('pages hold no end time for a deployment that has not ended', function (): void {
    $serverId = fake()->numerify('####');
    $deploymentId = fake()->numerify('####');
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('#######'),
                        'type' => 'sites',
                        'attributes' => [
                            'name' => fake()->domainName(),
                            'url' => fake()->url(),
                            'status' => 'deploying',
                            'php_version' => null,
                            'quick_deploy' => null,
                            'repository' => [
                                'url' => null,
                                'branch' => null,
                            ],
                        ],
                        'relationships' => [
                            'server' => [
                                'data' => [
                                    'type' => 'servers',
                                    'id' => $serverId,
                                ],
                            ],
                            'latestDeployment' => [
                                'data' => [
                                    'type' => 'deployments',
                                    'id' => $deploymentId,
                                ],
                            ],
                        ],
                    ],
                ],
                'included' => [
                    [
                        'id' => $serverId,
                        'type' => 'servers',
                        'attributes' => [
                            'slug' => fake()->slug(),
                            'name' => fake()->slug(),
                            'ip_address' => fake()->ipv4(),
                            'ubuntu_version' => null,
                        ],
                    ],
                    [
                        'id' => $deploymentId,
                        'type' => 'deployments',
                        'attributes' => [
                            'commit' => [
                                'hash' => fake()->sha1(),
                                'message' => fake()->sentence(),
                            ],
                            'status' => 'deploying',
                            'started_at' => fake()->iso8601(),
                            'ended_at' => null,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $sitesQueryResult = $sitesQuery->pages()->current();

    $latestDeployment = Assert::isInstanceOf(
        $sitesQueryResult->collectedSites->sole()->latestDeployment,
        CollectedDeployment::class,
    );
    expect($latestDeployment->endedAt)
        ->toBeNull();
});

test('pages end with the page without a next cursor', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($sitesQuery->pages());

    $http->assertSentCount(1);
});

test('pages read the php version of forge as major and minor', function (?string $forgePhpVersion, ?string $phpVersion): void {
    $serverId = fake()->numerify('####');
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('#######'),
                        'type' => 'sites',
                        'attributes' => [
                            'name' => fake()->domainName(),
                            'url' => fake()->url(),
                            'status' => fake()->slug(),
                            'php_version' => $forgePhpVersion,
                            'quick_deploy' => null,
                            'repository' => [
                                'url' => null,
                                'branch' => null,
                            ],
                        ],
                        'relationships' => [
                            'server' => [
                                'data' => [
                                    'type' => 'servers',
                                    'id' => $serverId,
                                ],
                            ],
                            'latestDeployment' => [
                                'data' => null,
                            ],
                        ],
                    ],
                ],
                'included' => [
                    [
                        'id' => $serverId,
                        'type' => 'servers',
                        'attributes' => [
                            'slug' => fake()->slug(),
                            'name' => fake()->slug(),
                            'ip_address' => fake()->ipv4(),
                            'ubuntu_version' => null,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $sitesQueryResult = $sitesQuery->pages()->current();

    expect($sitesQueryResult->collectedSites->sole()->phpVersion)
        ->toBe($phpVersion);
})->with([
    'php 8.5' => ['PHP 8.5', '8.5'],
    'php 7.4' => ['PHP 7.4', '7.4'],
    'no php' => [null, null],
    'unknown format' => ['php84', null],
]);

test('pages leave the operating system unknown for a server without an ubuntu version', function (): void {
    $serverId = fake()->numerify('####');
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('#######'),
                        'type' => 'sites',
                        'attributes' => [
                            'name' => fake()->domainName(),
                            'url' => fake()->url(),
                            'status' => fake()->slug(),
                            'php_version' => null,
                            'quick_deploy' => null,
                            'repository' => [
                                'url' => null,
                                'branch' => null,
                            ],
                        ],
                        'relationships' => [
                            'server' => [
                                'data' => [
                                    'type' => 'servers',
                                    'id' => $serverId,
                                ],
                            ],
                            'latestDeployment' => [
                                'data' => null,
                            ],
                        ],
                    ],
                ],
                'included' => [
                    [
                        'id' => $serverId,
                        'type' => 'servers',
                        'attributes' => [
                            'slug' => fake()->slug(),
                            'name' => fake()->slug(),
                            'ip_address' => fake()->ipv4(),
                            'ubuntu_version' => null,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $sitesQuery = new SitesQuery(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $this->application()->make(HttpFactory::class),
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $sitesQueryResult = $sitesQuery->pages()->current();

    expect($sitesQueryResult->collectedSites->sole()->serverOperatingSystem)
        ->toBeNull();
});
