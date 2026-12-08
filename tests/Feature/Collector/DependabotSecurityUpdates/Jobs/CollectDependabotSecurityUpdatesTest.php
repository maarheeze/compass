<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs\CollectDependabotSecurityUpdates;
use Maarheeze\Compass\Models\Repository;

test('handle stores the state of the dependabot security updates github answers for the repository', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'source' => $source,
        'dependabot_security_updates_state' => null,
    ]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['enabled' => true, 'paused' => true])]);

    $collectDependabotSecurityUpdates = new CollectDependabotSecurityUpdates($repository);
    $this->application()->call([$collectDependabotSecurityUpdates, 'handle']);

    $this->assertDatabaseHas(Repository::class, [
        'id' => $repository->id,
        'dependabot_security_updates_state' => DependabotSecurityUpdatesState::PAUSED,
    ]);
});

test('lock key is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectDependabotSecurityUpdates = new CollectDependabotSecurityUpdates($repository);
    $lockKey = $collectDependabotSecurityUpdates->lockKey();

    expect($lockKey)
        ->toBe($repository->id->toString());
});

test('skips subject is false', function (): void {
    $collectDependabotSecurityUpdates = new CollectDependabotSecurityUpdates(Repository::factory()->create());

    $skipsSubject = $collectDependabotSecurityUpdates->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectDependabotSecurityUpdates = new CollectDependabotSecurityUpdates($repository);
    $subject = $collectDependabotSecurityUpdates->subject();

    expect($subject)
        ->toBe($repository);
});
