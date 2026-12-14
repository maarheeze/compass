<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\SecurityAlertsCollected;
use Maarheeze\Compass\Collector\SecurityAlerts\Jobs\CollectSecurityAlerts;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Uuid\Uuid;

test('handle stores the security alerts of the page', function (): void {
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

    $collectSecurityAlerts = new CollectSecurityAlerts($runId, $source);
    $this->application()->call([$collectSecurityAlerts, 'handle']);

    $this->assertDatabaseHas(SecurityAlert::class, [
        'source' => $source,
        'external_reference' => sprintf('%s#%d', $repositoryFullName, $alertNumber),
        'run_id' => $runId,
    ]);
});

test('handle marks closed the security alerts of another run on the last page', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $securityAlert = SecurityAlert::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([])]);

    $collectSecurityAlerts = new CollectSecurityAlerts(Uuid::generate(), $source);
    $this->application()->call([$collectSecurityAlerts, 'handle']);

    $this->assertDatabaseMissing(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => null,
    ]);
});

test('handle raises security alerts collected for the source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([])]);

    $collectSecurityAlerts = new CollectSecurityAlerts(Uuid::generate(), $source);
    $this->application()->call([$collectSecurityAlerts, 'handle']);

    $eventFake->assertDispatched(
        SecurityAlertsCollected::class,
        static function (SecurityAlertsCollected $securityAlertsCollected) use ($source): bool {
            return $securityAlertsCollected->source === $source;
        },
    );
});

test('handle refuses a source without a security alerts collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);

    $collectSecurityAlerts = new CollectSecurityAlerts(Uuid::generate(), $key);
    $this->application()->call([$collectSecurityAlerts, 'handle']);
})->throws(InvalidArgumentException::class);

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectSecurityAlerts = new CollectSecurityAlerts(Uuid::generate(), $source);
    $lockKey = $collectSecurityAlerts->lockKey();

    expect($lockKey)
        ->toBe($source);
});
