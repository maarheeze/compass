<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotNotAsRequiredOnRepositoriesCollected;
use Maarheeze\Compass\Alerts\Types\DependabotNpmNotAsRequired;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Models\Repository;

test('handle observes a repository of the source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source]);

    $evaluateDependabotNotAsRequiredOnRepositoriesCollected = $this->application()->make(EvaluateDependabotNotAsRequiredOnRepositoriesCollected::class);
    $evaluateDependabotNotAsRequiredOnRepositoriesCollected->handle(new RepositoriesCollected($repository->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($repository): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($repository): bool {
                return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
                    && $conditionObservation->subject instanceof Repository
                    && $conditionObservation->subject->is($repository);
            });
        },
    );
});

test('handle observes nothing for a repository of another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    Repository::factory()->create(['source' => fake()->unique()->slug()]);

    $evaluateDependabotNotAsRequiredOnRepositoriesCollected = $this->application()->make(EvaluateDependabotNotAsRequiredOnRepositoriesCollected::class);
    $evaluateDependabotNotAsRequiredOnRepositoriesCollected->handle(new RepositoriesCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});
