<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedDependabotSecurityAlertCollection;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\CollectedDependabotSecurityAlert;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertSynchroniser;
use Maarheeze\Compass\Models\DependabotSecurityAlert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Tests\Fixtures\CollectedDependabotSecurityAlertFactory;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('store dependabot security alerts stores a dependabot security alert of the source', function (): void {
    $source = fake()->slug();
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();
    $runId = Uuid::generate();

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
        new CollectedDependabotSecurityAlertCollection([$collectedDependabotSecurityAlert]),
        $source,
        $runId,
    );

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'source' => $source,
        'repository_lookup_key' => $collectedDependabotSecurityAlert->repositoryLookupKey,
        'external_reference' => $collectedDependabotSecurityAlert->externalReference,
        'severity' => $collectedDependabotSecurityAlert->severity,
        'package_name' => $collectedDependabotSecurityAlert->packageName,
        'ecosystem' => $collectedDependabotSecurityAlert->ecosystem,
        'summary' => $collectedDependabotSecurityAlert->summary,
        'source_url' => $collectedDependabotSecurityAlert->sourceUrl,
        'run_id' => $runId,
    ]);
});

test('store dependabot security alerts stamps a dependabot security alert with the moment it was collected', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
        new CollectedDependabotSecurityAlertCollection([$collectedDependabotSecurityAlert]),
        $source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'source' => $source,
        'external_reference' => $collectedDependabotSecurityAlert->externalReference,
        'collected_at' => $now,
    ]);
});

test('store dependabot security alerts updates a dependabot security alert stored before', function (): void {
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create([
        'external_reference' => $collectedDependabotSecurityAlert->externalReference,
    ]);
    $runId = Uuid::generate();

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
        new CollectedDependabotSecurityAlertCollection([$collectedDependabotSecurityAlert]),
        $dependabotSecurityAlert->source,
        $runId,
    );

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'id' => $dependabotSecurityAlert->id,
        'summary' => $collectedDependabotSecurityAlert->summary,
        'run_id' => $runId,
    ]);
});

test('store dependabot security alerts links a dependabot security alert to its repository of the source', function (): void {
    $repository = Repository::factory()->create();
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();
    $collectedDependabotSecurityAlertOfRepository = new CollectedDependabotSecurityAlert(
        $repository->full_name,
        $collectedDependabotSecurityAlert->externalReference,
        $collectedDependabotSecurityAlert->severity,
        $collectedDependabotSecurityAlert->packageName,
        $collectedDependabotSecurityAlert->ecosystem,
        $collectedDependabotSecurityAlert->summary,
        $collectedDependabotSecurityAlert->sourceUrl,
        $collectedDependabotSecurityAlert->openedAt,
    );

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
        new CollectedDependabotSecurityAlertCollection([$collectedDependabotSecurityAlertOfRepository]),
        $repository->source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'source' => $repository->source,
        'external_reference' => $collectedDependabotSecurityAlert->externalReference,
        'repository_id' => $repository->id,
    ]);
});

test('store dependabot security alerts leaves a dependabot security alert unlinked to a repository of another source', function (): void {
    $source = fake()->unique()->slug();
    $repository = Repository::factory()->create(['source' => fake()->unique()->slug()]);
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();
    $collectedDependabotSecurityAlertOfRepository = new CollectedDependabotSecurityAlert(
        $repository->full_name,
        $collectedDependabotSecurityAlert->externalReference,
        $collectedDependabotSecurityAlert->severity,
        $collectedDependabotSecurityAlert->packageName,
        $collectedDependabotSecurityAlert->ecosystem,
        $collectedDependabotSecurityAlert->summary,
        $collectedDependabotSecurityAlert->sourceUrl,
        $collectedDependabotSecurityAlert->openedAt,
    );

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
        new CollectedDependabotSecurityAlertCollection([$collectedDependabotSecurityAlertOfRepository]),
        $source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(DependabotSecurityAlert::class, [
        'source' => $source,
        'external_reference' => $collectedDependabotSecurityAlert->externalReference,
        'repository_id' => null,
    ]);
});

test('delete uncollected deletes a dependabot security alert of the source of another run', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->deleteUncollected($dependabotSecurityAlert->source, Uuid::generate());

    $this->assertModelMissing($dependabotSecurityAlert);
});

test('delete uncollected keeps a dependabot security alert of the run', function (): void {
    $runId = Uuid::generate();
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create(['run_id' => $runId]);

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->deleteUncollected($dependabotSecurityAlert->source, $runId);

    $this->assertModelExists($dependabotSecurityAlert);
});

test('delete uncollected keeps a dependabot security alert of another source', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create(['source' => fake()->unique()->slug()]);

    $dependabotSecurityAlertSynchroniser = $this->application()->make(DependabotSecurityAlertSynchroniser::class);
    $dependabotSecurityAlertSynchroniser->deleteUncollected(fake()->unique()->slug(), Uuid::generate());

    $this->assertModelExists($dependabotSecurityAlert);
});
