<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\Jobs\CollectDependabotSecurityAlerts;
use Maarheeze\Compass\Models\DependabotSecurityAlert;
use Maarheeze\Uuid\Uuid;

test('handle stores the dependabot security alerts of the page', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repositoryFullName = sprintf('%s/%s', fake()->slug(), fake()->slug());
    $alertNumber = fake()->numberBetween(1, 9999);
    $runId = Uuid::generate();
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                [
                    'number' => $alertNumber,
                    'html_url' => fake()->url(),
                    'created_at' => fake()->iso8601(),
                    'repository' => ['full_name' => $repositoryFullName],
                    'dependency' => ['package' => ['name' => fake()->slug(), 'ecosystem' => 'composer']],
                    'security_advisory' => ['severity' => 'high', 'summary' => fake()->sentence()],
                ],
            ]),
        ]);

    $collectDependabotSecurityAlerts = new CollectDependabotSecurityAlerts($runId, $source);
    $this->application()->call([$collectDependabotSecurityAlerts, 'handle']);

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'source' => $source,
        'external_reference' => sprintf('%s#%d', $repositoryFullName, $alertNumber),
        'run_id' => $runId,
    ]);
});

test('handle deletes the dependabot security alerts of another run on the last page', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([])]);

    $collectDependabotSecurityAlerts = new CollectDependabotSecurityAlerts(Uuid::generate(), $source);
    $this->application()->call([$collectDependabotSecurityAlerts, 'handle']);

    $this->assertModelMissing($dependabotSecurityAlert);
});

test('handle refuses a source without a dependabot security alerts collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);

    $collectDependabotSecurityAlerts = new CollectDependabotSecurityAlerts(Uuid::generate(), $key);
    $this->application()->call([$collectDependabotSecurityAlerts, 'handle']);
})->throws(InvalidArgumentException::class);

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectDependabotSecurityAlerts = new CollectDependabotSecurityAlerts(Uuid::generate(), $source);
    $lockKey = $collectDependabotSecurityAlerts->lockKey();

    expect($lockKey)
        ->toBe($source);
});
