<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteDeploymentOverdue;
use Maarheeze\Compass\Alerts\Types\SiteDeploymentOverdue;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle observes an overdue deployment now', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $autoDeployGraceMinutes = fake()->numberBetween(1, 60);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
        'last_commit_committed_at' => $now->subSeconds(fake()->numberBetween($autoDeployGraceMinutes * 60, 86400)),
    ]);
    $site = Site::factory()->create([
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
        'auto_deploy' => true,
        'auto_deploy_grace_minutes' => $autoDeployGraceMinutes,
    ]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => fake()->unique()->sha1()]);

    $evaluateOverdueDeployment = $this->application()->make(EvaluateSiteDeploymentOverdue::class);
    $evaluateOverdueDeployment->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $site): bool {
                return $conditionObservation->alertType instanceof SiteDeploymentOverdue
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site)
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes an up-to-date site without an overdue deployment now', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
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

    $evaluateOverdueDeployment = $this->application()->make(EvaluateSiteDeploymentOverdue::class);
    $evaluateOverdueDeployment->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $site): bool {
                return $conditionObservation->alertType instanceof SiteDeploymentOverdue
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site)
                    && $conditionObservation->condition === ConditionState::RESOLVED
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes a site deploying another branch not applicable now', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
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

    $evaluateOverdueDeployment = $this->application()->make(EvaluateSiteDeploymentOverdue::class);
    $evaluateOverdueDeployment->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $site): bool {
                return $conditionObservation->alertType instanceof SiteDeploymentOverdue
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site)
                    && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes nothing for a site of another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    Site::factory()->create(['source' => fake()->unique()->slug()]);

    $evaluateOverdueDeployment = $this->application()->make(EvaluateSiteDeploymentOverdue::class);
    $evaluateOverdueDeployment->handle(new SitesCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});
