<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteBehindOnRepositoriesCollected;
use Maarheeze\Compass\Alerts\Types\SiteBehind;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;

test('handle observes a site whose repository belongs to the source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);

    $evaluateSiteBehindOnRepositoriesCollected = $this->application()->make(EvaluateSiteBehindOnRepositoriesCollected::class);
    $evaluateSiteBehindOnRepositoriesCollected->handle(new RepositoriesCollected($repository->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($site): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($site): bool {
                return $conditionObservation->alertType instanceof SiteBehind
                    && $conditionObservation->subject instanceof Site
                    && $conditionObservation->subject->is($site);
            });
        },
    );
});

test('handle observes nothing for a site whose repository belongs to another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'source' => fake()->unique()->slug(),
    ]);
    Site::factory()->create(['repository_url' => $repository->source_url]);

    $evaluateSiteBehindOnRepositoriesCollected = $this->application()->make(EvaluateSiteBehindOnRepositoriesCollected::class);
    $evaluateSiteBehindOnRepositoriesCollected->handle(new RepositoriesCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});
