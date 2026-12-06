<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\SiteBehindEvaluator;
use Maarheeze\Compass\Alerts\Types\SiteBehind;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('conditionObservation observes a site behind past its grace now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $behindGraceMinutes = fake()->numberBetween(1, 120);
    $this->setConfiguration('compass.sources', [$source => ['behind_grace_minutes' => $behindGraceMinutes]]);
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
        'last_commit_committed_at' => $now->subSeconds(fake()->numberBetween($behindGraceMinutes * 60, 86400)),
    ]);
    $site = Site::factory()->create([
        'source' => $source,
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
        'auto_deploy' => false,
    ]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => fake()->unique()->sha1()]);

    $siteBehindEvaluator = $this->application()->make(SiteBehindEvaluator::class);
    $conditionObservation = Assert::isInstanceOf(
        $siteBehindEvaluator->conditionObservation($site),
        ConditionObservation::class,
    );

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(SiteBehind::class)
        ->and($conditionObservation->subject)
        ->toBe($site)
        ->and($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});

test('conditionObservation observes nothing for a site behind within its grace', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $behindGraceMinutes = fake()->numberBetween(1, 120);
    $this->setConfiguration('compass.sources', [$source => ['behind_grace_minutes' => $behindGraceMinutes]]);
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
        'last_commit_committed_at' => $now->subSeconds(fake()->numberBetween(0, $behindGraceMinutes * 60 - 1)),
    ]);
    $site = Site::factory()->create([
        'source' => $source,
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
        'auto_deploy' => false,
    ]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => fake()->unique()->sha1()]);

    $siteBehindEvaluator = $this->application()->make(SiteBehindEvaluator::class);
    $conditionObservation = $siteBehindEvaluator->conditionObservation($site);

    expect($conditionObservation)->toBeNull();
});

test('conditionObservation observes nothing for a site behind whose source is not configured', function (): void {
    $this->setConfiguration('compass.sources', []);
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
    ]);
    $site = Site::factory()->create([
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
        'auto_deploy' => false,
    ]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => fake()->unique()->sha1()]);

    $siteBehindEvaluator = $this->application()->make(SiteBehindEvaluator::class);
    $conditionObservation = $siteBehindEvaluator->conditionObservation($site);

    expect($conditionObservation)->toBeNull();
});

test('conditionObservation observes an up-to-date site no longer behind now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create([
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
    ]);
    Deployment::factory()
        ->for($site)
        ->create([
            'status' => DeploymentStatus::SUCCEEDED,
            'commit_hash' => $repository->last_commit_sha,
        ]);

    $siteBehindEvaluator = $this->application()->make(SiteBehindEvaluator::class);
    $conditionObservation = Assert::isInstanceOf(
        $siteBehindEvaluator->conditionObservation($site),
        ConditionObservation::class,
    );

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(SiteBehind::class)
        ->and($conditionObservation->subject)
        ->toBe($site)
        ->and($conditionObservation->condition)
        ->toBe(ConditionState::RESOLVED)
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});

test('conditionObservation observes a site deploying another branch not applicable now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'default_branch' => fake()->unique()->slug(),
    ]);
    $site = Site::factory()->create([
        'repository_url' => $repository->source_url,
        'repository_branch' => fake()->unique()->slug(),
    ]);

    $siteBehindEvaluator = $this->application()->make(SiteBehindEvaluator::class);
    $conditionObservation = Assert::isInstanceOf(
        $siteBehindEvaluator->conditionObservation($site),
        ConditionObservation::class,
    );

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(SiteBehind::class)
        ->and($conditionObservation->subject)
        ->toBe($site)
        ->and($conditionObservation->condition)
        ->toBe(ConditionState::NOT_APPLICABLE)
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});
