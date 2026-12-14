<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\RepositoryMissingIgnored;
use Maarheeze\Compass\Collector\Repositories\MissingRepositoryResolver;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('can ignore is true for a missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $canIgnore = $missingRepositoryResolver->canIgnore($repository);

    expect($canIgnore)
        ->toBeTrue();
});

test('can ignore is false for a collected repository', function (): void {
    $repository = Repository::factory()->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $canIgnore = $missingRepositoryResolver->canIgnore($repository);

    expect($canIgnore)
        ->toBeFalse();
});

test('can ignore is false for a repository that is already ignored', function (): void {
    $repository = Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => fake()->dateTime(),
    ]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $canIgnore = $missingRepositoryResolver->canIgnore($repository);

    expect($canIgnore)
        ->toBeFalse();
});

test('delete deletes a missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);

    $this->assertModelMissing($repository);
});

test('delete deletes the alerts of the missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $alert = Alert::factory()
        ->repositoryMissing()
        ->for($repository, 'subject')
        ->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);

    $this->assertModelMissing($alert);
});

test('delete deletes the security alerts of the missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $securityAlert = SecurityAlert::factory()
        ->for($repository)
        ->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);

    $this->assertModelMissing($securityAlert);
});

test('delete deletes the alerts of the security alerts of the missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $alert = Alert::factory()
        ->securityAlertCritical()
        ->for(SecurityAlert::factory()->for($repository), 'subject')
        ->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);

    $this->assertModelMissing($alert);
});

test('delete keeps the alerts of another repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $otherAlert = Alert::factory()
        ->repositoryMissing()
        ->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);

    $this->assertModelExists($otherAlert);
});

test('delete refuses a collected repository', function (): void {
    $repository = Repository::factory()->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->delete($repository);
})->throws(ModelNotFoundException::class);

test('ignore marks a missing repository ignored now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->ignore($repository);

    $this->assertDatabaseHas(Repository::class, [
        'id' => $repository->id,
        'missing_ignored_at' => $now,
    ]);
});

test('ignore raises repository missing ignored with the repository', function (): void {
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->ignore($repository);

    $eventFake->assertDispatched(RepositoryMissingIgnored::class, static function (RepositoryMissingIgnored $repositoryMissingIgnored) use ($repository): bool {
        return $repositoryMissingIgnored->repository->is($repository);
    });
});

test('ignore refuses a collected repository', function (): void {
    $repository = Repository::factory()->create();

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->ignore($repository);
})->throws(ModelNotFoundException::class);

test('ignore refuses a repository that is already ignored', function (): void {
    $repository = Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => fake()->dateTime(),
    ]);

    $missingRepositoryResolver = $this->application()->make(MissingRepositoryResolver::class);
    $missingRepositoryResolver->ignore($repository);
})->throws(ModelNotFoundException::class);
