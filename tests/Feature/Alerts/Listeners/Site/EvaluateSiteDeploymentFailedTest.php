<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteDeploymentFailed;
use Maarheeze\Compass\Alerts\Types\SiteDeploymentFailed;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle observes the condition of the latest deployment now', function (
    DeploymentStatus $deploymentStatus,
    ConditionState $expectedCondition,
): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $site = Site::factory()->create();
    Deployment::factory()
        ->for($site)
        ->create(['status' => $deploymentStatus]);

    $evaluateSiteDeploymentFailed = $this->application()->make(EvaluateSiteDeploymentFailed::class);
    $evaluateSiteDeploymentFailed->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($expectedCondition, $now, $site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($expectedCondition, $now, $site): bool {
                return $conditionObservation->alertType instanceof SiteDeploymentFailed
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site)
                    && $conditionObservation->condition === $expectedCondition
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
})->with([
    'failed' => [DeploymentStatus::FAILED, ConditionState::ACTIVE],
    'succeeded' => [DeploymentStatus::SUCCEEDED, ConditionState::RESOLVED],
]);

test('handle observes a site that was never deployed not applicable now', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $site = Site::factory()->create();

    $evaluateSiteDeploymentFailed = $this->application()->make(EvaluateSiteDeploymentFailed::class);
    $evaluateSiteDeploymentFailed->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $site): bool {
                return $conditionObservation->alertType instanceof SiteDeploymentFailed
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site)
                    && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes nothing for a site whose latest deployment neither succeeded nor failed', function (
    DeploymentStatus $deploymentStatus,
): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $site = Site::factory()->create();
    Deployment::factory()
        ->for($site)
        ->create(['status' => $deploymentStatus]);

    $evaluateSiteDeploymentFailed = $this->application()->make(EvaluateSiteDeploymentFailed::class);
    $evaluateSiteDeploymentFailed->handle(new SitesCollected($site->source));

    $busFake->assertNothingDispatched();
})->with([
    'cancelled' => [DeploymentStatus::CANCELLED],
    'queued' => [DeploymentStatus::QUEUED],
    'running' => [DeploymentStatus::RUNNING],
]);

test('handle observes nothing for a site of another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    Site::factory()->create(['source' => fake()->unique()->slug()]);

    $evaluateSiteDeploymentFailed = $this->application()->make(EvaluateSiteDeploymentFailed::class);
    $evaluateSiteDeploymentFailed->handle(new SitesCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});
