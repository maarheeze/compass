<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\CollectedDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesSynchroniser;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('store dependabot security updates stores the state of the dependabot security updates of the repository', function (): void {
    $repository = Repository::factory()->create(['dependabot_security_updates_state' => null]);
    $dependabotSecurityUpdatesState = Assert::isInstanceOf(
        fake()->randomElement(DependabotSecurityUpdatesState::cases()),
        DependabotSecurityUpdatesState::class,
    );

    $dependabotSecurityUpdatesSynchroniser = $this->application()->make(DependabotSecurityUpdatesSynchroniser::class);
    $dependabotSecurityUpdatesSynchroniser->storeDependabotSecurityUpdates(
        $repository,
        new CollectedDependabotSecurityUpdates($dependabotSecurityUpdatesState),
    );

    $this->assertDatabaseHas(Repository::class, [
        'id' => $repository->id,
        'dependabot_security_updates_state' => $dependabotSecurityUpdatesState,
    ]);
});

test('store dependabot security updates stamps the repository with the moment they were collected', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['dependabot_security_updates_collected_at' => null]);

    $dependabotSecurityUpdatesSynchroniser = $this->application()->make(DependabotSecurityUpdatesSynchroniser::class);
    $dependabotSecurityUpdatesSynchroniser->storeDependabotSecurityUpdates(
        $repository,
        new CollectedDependabotSecurityUpdates(Assert::isInstanceOf(
            fake()->randomElement(DependabotSecurityUpdatesState::cases()),
            DependabotSecurityUpdatesState::class,
        )),
    );

    $this->assertDatabaseHas(Repository::class, [
        'id' => $repository->id,
        'dependabot_security_updates_collected_at' => $now,
    ]);
});
