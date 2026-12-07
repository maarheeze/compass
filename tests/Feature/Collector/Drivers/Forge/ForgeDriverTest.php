<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeClient;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeDriver;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;

test('server monitors throws collecting failed when forge fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/.*/',
    );
    $forgeDriver->serverMonitors(Server::factory()->create());
})->throws(CollectingFailed::class);

test('site domains throws collecting failed when forge fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/.*/',
    );
    $forgeDriver->siteDomains(Site::factory()->create());
})->throws(CollectingFailed::class);

test('site processes throws collecting failed when forge fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/.*/',
    );
    $forgeDriver->siteProcesses(Site::factory()->create());
})->throws(CollectingFailed::class);

test('sites yields the collected sites of each page', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => fake()->sha1(),
        ],
    ]);
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => null,
        ],
    ]);
    $http->fake(['*' => $responseSequence]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/.*/',
    );
    $collectedSitesPerPage = iterator_to_array($forgeDriver->sites());

    expect($collectedSitesPerPage)
        ->toEqual([new CollectedSiteCollection(), new CollectedSiteCollection()]);
});

test('sites yields only the collected sites on servers matching the server pattern', function (): void {
    $serverId = fake()->numerify('####');
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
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
                        'ip_address' => null,
                        'ubuntu_version' => null,
                    ],
                ],
            ],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/\A\z/',
    );

    expect($forgeDriver->sites()->current())
        ->toEqual(new CollectedSiteCollection());
});

test('sites throws collecting failed when forge fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $forgeDriver = new ForgeDriver(
        $this->application()->make(CollectorLogger::class),
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
        '/.*/',
    );
    iterator_to_array($forgeDriver->sites());
})->throws(CollectingFailed::class);
