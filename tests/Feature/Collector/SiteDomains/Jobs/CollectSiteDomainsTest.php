<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collector\SiteDomains\Jobs\CollectSiteDomains;
use Maarheeze\Compass\Collector\SiteDomains\SiteDomainStatus;
use Maarheeze\Compass\Collector\SiteDomains\SiteDomainType;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteDomain;
use Webmozart\Assert\Assert;

test('handle stores the domains forge lists for the site', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $site = Site::factory()->create(['source' => $source]);
    $name = fake()->domainName();
    $type = Assert::isInstanceOf(fake()->randomElement(SiteDomainType::cases()), SiteDomainType::class);
    $status = Assert::isInstanceOf(fake()->randomElement(SiteDomainStatus::cases()), SiteDomainStatus::class);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => fake()->numerify('####'),
                        'type' => 'domainRecords',
                        'attributes' => [
                            'name' => $name,
                            'type' => $type->value,
                            'status' => $status->value,
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $collectSiteDomains = new CollectSiteDomains($site);
    $this->application()->call([$collectSiteDomains, 'handle']);

    $this->assertDatabaseHas(SiteDomain::class, [
        'site_id' => $site->id,
        'name' => $name,
        'type' => $type,
        'status' => $status,
    ]);
});

test('lock key is the site', function (): void {
    $site = Site::factory()->create();

    $collectSiteDomains = new CollectSiteDomains($site);
    $lockKey = $collectSiteDomains->lockKey();

    expect($lockKey)
        ->toBe($site->id->toString());
});

test('skips subject is false', function (): void {
    $collectSiteDomains = new CollectSiteDomains(Site::factory()->create());

    $skipsSubject = $collectSiteDomains->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the site', function (): void {
    $site = Site::factory()->create();

    $collectSiteDomains = new CollectSiteDomains($site);
    $subject = $collectSiteDomains->subject();

    expect($subject)
        ->toBe($site);
});
