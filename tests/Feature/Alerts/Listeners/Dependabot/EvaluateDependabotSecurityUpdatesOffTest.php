<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotSecurityUpdatesOff;
use Maarheeze\Compass\Alerts\Types\DependabotSecurityUpdatesOff;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\Events\DependabotSecurityUpdatesCollected;
use Maarheeze\Compass\Models\Repository;

test('handle observes the repository whose dependabot security updates were collected', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create([
        'dependabot_security_updates_state' => fake()->randomElement(DependabotSecurityUpdatesState::cases()),
    ]);

    $evaluateDependabotSecurityUpdatesOff = $this->application()->make(EvaluateDependabotSecurityUpdatesOff::class);
    $evaluateDependabotSecurityUpdatesOff->handle(new DependabotSecurityUpdatesCollected($repository));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($repository): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($repository): bool {
                return $conditionObservation->alertType instanceof DependabotSecurityUpdatesOff
                    && $conditionObservation->subject === $repository;
            });
        },
    );
});

test('handle observes nothing for a repository whose dependabot security updates were not collected yet', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create(['dependabot_security_updates_state' => null]);

    $evaluateDependabotSecurityUpdatesOff = $this->application()->make(EvaluateDependabotSecurityUpdatesOff::class);
    $evaluateDependabotSecurityUpdatesOff->handle(new DependabotSecurityUpdatesCollected($repository));

    $busFake->assertNotDispatched(HandleConditionObservations::class);
});
