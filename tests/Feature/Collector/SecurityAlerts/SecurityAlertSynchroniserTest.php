<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collector\SecurityAlerts\CollectedSecurityAlert;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSynchroniser;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Tests\Fixtures\CollectedSecurityAlertFactory;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('store security alerts stores a security alert of the source', function (): void {
    $source = fake()->slug();
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();
    $runId = Uuid::generate();

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlert]),
        $source,
        $runId,
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'source' => $source,
        'repository_lookup_key' => $collectedSecurityAlert->repositoryLookupKey,
        'external_reference' => $collectedSecurityAlert->externalReference,
        'severity' => $collectedSecurityAlert->severity,
        'package_name' => $collectedSecurityAlert->packageName,
        'ecosystem' => $collectedSecurityAlert->ecosystem,
        'summary' => $collectedSecurityAlert->summary,
        'source_url' => $collectedSecurityAlert->sourceUrl,
        'run_id' => $runId,
    ]);
});

test('store security alerts stamps a security alert with the moment it was collected', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlert]),
        $source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'source' => $source,
        'external_reference' => $collectedSecurityAlert->externalReference,
        'collected_at' => $now,
    ]);
});

test('store security alerts updates a security alert stored before', function (): void {
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();
    $securityAlert = SecurityAlert::factory()->create([
        'external_reference' => $collectedSecurityAlert->externalReference,
    ]);
    $runId = Uuid::generate();

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlert]),
        $securityAlert->source,
        $runId,
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'summary' => $collectedSecurityAlert->summary,
        'run_id' => $runId,
    ]);
});

test('store security alerts links a security alert to its repository of the source', function (): void {
    $repository = Repository::factory()->create();
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();
    $collectedSecurityAlertOfRepository = new CollectedSecurityAlert(
        $repository->full_name,
        $collectedSecurityAlert->externalReference,
        $collectedSecurityAlert->severity,
        $collectedSecurityAlert->packageName,
        $collectedSecurityAlert->ecosystem,
        $collectedSecurityAlert->summary,
        $collectedSecurityAlert->sourceUrl,
        $collectedSecurityAlert->openedAt,
    );

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlertOfRepository]),
        $repository->source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'source' => $repository->source,
        'external_reference' => $collectedSecurityAlert->externalReference,
        'repository_id' => $repository->id,
    ]);
});

test('store security alerts leaves a security alert unlinked to a repository of another source', function (): void {
    $source = fake()->unique()->slug();
    $repository = Repository::factory()->create(['source' => fake()->unique()->slug()]);
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();
    $collectedSecurityAlertOfRepository = new CollectedSecurityAlert(
        $repository->full_name,
        $collectedSecurityAlert->externalReference,
        $collectedSecurityAlert->severity,
        $collectedSecurityAlert->packageName,
        $collectedSecurityAlert->ecosystem,
        $collectedSecurityAlert->summary,
        $collectedSecurityAlert->sourceUrl,
        $collectedSecurityAlert->openedAt,
    );

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlertOfRepository]),
        $source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'source' => $source,
        'external_reference' => $collectedSecurityAlert->externalReference,
        'repository_id' => null,
    ]);
});

test('store security alerts clears the closed mark of a security alert that came back', function (): void {
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();
    $securityAlert = SecurityAlert::factory()->create([
        'external_reference' => $collectedSecurityAlert->externalReference,
        'closed_at' => fake()->dateTime(),
    ]);

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->storeSecurityAlerts(
        new CollectedSecurityAlertCollection([$collectedSecurityAlert]),
        $securityAlert->source,
        Uuid::generate(),
    );

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => null,
    ]);
});

test('mark uncollected closed marks closed a security alert of the source of another run', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->markUncollectedClosed($securityAlert->source, Uuid::generate());

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => $now,
    ]);
});

test('mark uncollected closed keeps the moment a security alert was closed before', function (): void {
    $closedAt = CarbonImmutable::parse(fake()->iso8601());
    $securityAlert = SecurityAlert::factory()->create(['closed_at' => $closedAt]);

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->markUncollectedClosed($securityAlert->source, Uuid::generate());

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => $closedAt,
    ]);
});

test('mark uncollected closed keeps a security alert of the run open', function (): void {
    $runId = Uuid::generate();
    $securityAlert = SecurityAlert::factory()->create(['run_id' => $runId]);

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->markUncollectedClosed($securityAlert->source, $runId);

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => null,
    ]);
});

test('mark uncollected closed keeps a security alert of another source open', function (): void {
    $securityAlert = SecurityAlert::factory()->create(['source' => fake()->unique()->slug()]);

    $securityAlertSynchroniser = $this->application()->make(SecurityAlertSynchroniser::class);
    $securityAlertSynchroniser->markUncollectedClosed(fake()->unique()->slug(), Uuid::generate());

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $securityAlert->id,
        'closed_at' => null,
    ]);
});
