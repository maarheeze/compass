<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluatePhpConstraintOnSitesCollected;
use Maarheeze\Compass\Alerts\Types\ComposerPhpConstraintBelowSites;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;

test('handle observes a repository with a site of the source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);

    $evaluatePhpConstraintOnSitesCollected = $this->application()->make(EvaluatePhpConstraintOnSitesCollected::class);
    $evaluatePhpConstraintOnSitesCollected->handle(new SitesCollected($site->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($repository): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($repository): bool {
                return $conditionObservation->alertType instanceof ComposerPhpConstraintBelowSites
                    && $conditionObservation->subject instanceof Repository
                    && $conditionObservation->subject->is($repository);
            });
        },
    );
});

test('handle observes nothing for a repository with only sites of another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'source' => fake()->unique()->slug(),
    ]);

    $evaluatePhpConstraintOnSitesCollected = $this->application()->make(EvaluatePhpConstraintOnSitesCollected::class);
    $evaluatePhpConstraintOnSitesCollected->handle(new SitesCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});
