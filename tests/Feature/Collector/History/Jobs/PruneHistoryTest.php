<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\History\Jobs\PruneHistory;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle deletes an endpoint check created longer ago than the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'created_at' => $now->subDays($historyDays)->subMinutes(fake()->numberBetween(1, 1000)),
    ]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseMissing(SiteEndpointCheck::class, ['id' => $siteEndpointCheck->id]);
});

test('handle keeps an endpoint check created within the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'created_at' => $now->subDays($historyDays)->addMinutes(fake()->numberBetween(1, 1000)),
    ]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, ['id' => $siteEndpointCheck->id]);
});

test('handle deletes a run created longer ago than the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $run = Run::factory()->create([
        'created_at' => $now->subDays($historyDays)->subMinutes(fake()->numberBetween(1, 1000)),
    ]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseMissing(Run::class, ['id' => $run->id]);
});

test('handle keeps a run created within the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $run = Run::factory()->create([
        'created_at' => $now->subDays($historyDays)->addMinutes(fake()->numberBetween(1, 1000)),
    ]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseHas(Run::class, ['id' => $run->id]);
});

test('handle deletes an alert marked done longer ago than the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $alert = Alert::factory()
        ->done()
        ->create(['done_at' => $now->subDays($historyDays)->subMinutes(fake()->numberBetween(1, 1000))]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseMissing(Alert::class, ['id' => $alert->id]);
});

test('handle keeps an alert marked done within the history days', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $alert = Alert::factory()
        ->done()
        ->create(['done_at' => $now->subDays($historyDays)->addMinutes(fake()->numberBetween(1, 1000))]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseHas(Alert::class, ['id' => $alert->id]);
});

test('handle keeps an alert that is not done, however old', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $historyDays = fake()->numberBetween(1, 90);
    $this->setConfiguration('compass.history_days', $historyDays);
    $alert = Alert::factory()
        ->active()
        ->create(['created_at' => $now->subDays($historyDays)->subMinutes(fake()->numberBetween(1, 1000))]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertDatabaseHas(Alert::class, ['id' => $alert->id]);
});

test('handle deletes a closed security alert without any alert', function (): void {
    $securityAlert = SecurityAlert::factory()->create(['closed_at' => fake()->dateTime()]);

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertModelMissing($securityAlert);
});

test('handle deletes the alert checks of a closed security alert without any alert', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create(['closed_at' => fake()->dateTime()]);
    $alertCheck = AlertCheck::factory()
        ->for($securityAlert, 'subject')
        ->create();

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertModelMissing($alertCheck);
});

test('handle keeps a closed security alert with an alert', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create(['closed_at' => fake()->dateTime()]);
    Alert::factory()
        ->resolved()
        ->securityAlertCritical()
        ->for($securityAlert, 'subject')
        ->create();

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertModelExists($securityAlert);
});

test('handle keeps an open security alert without any alert', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $pruneHistory = new PruneHistory();
    $this->application()->call([$pruneHistory, 'handle']);

    $this->assertModelExists($securityAlert);
});

test('lock key is the history task', function (): void {
    $pruneHistory = new PruneHistory();

    expect($pruneHistory->lockKey())
        ->toBe(TaskType::HISTORY->value);
});
