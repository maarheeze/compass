<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\SecurityAlert\EvaluateSecurityAlerts;
use Maarheeze\Compass\Collector\Events\SecurityAlertsCollected;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;

test('handle observes a security alert of the source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create();

    $evaluateSecurityAlerts = $this->application()->make(EvaluateSecurityAlerts::class);
    $evaluateSecurityAlerts->handle(new SecurityAlertsCollected($securityAlert->source));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($securityAlert): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($securityAlert): bool {
                return $conditionObservation->subject instanceof SecurityAlert
                    && $conditionObservation->subject->is($securityAlert);
            });
        },
    );
});

test('handle observes nothing for a security alert of another source', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    SecurityAlert::factory()
        ->for(Repository::factory())
        ->create(['source' => fake()->unique()->slug()]);

    $evaluateSecurityAlerts = $this->application()->make(EvaluateSecurityAlerts::class);
    $evaluateSecurityAlerts->handle(new SecurityAlertsCollected(fake()->unique()->slug()));

    $busFake->assertNothingDispatched();
});

test('handle observes nothing for a security alert without a stored repository', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $securityAlert = SecurityAlert::factory()->create(['repository_id' => null]);

    $evaluateSecurityAlerts = $this->application()->make(EvaluateSecurityAlerts::class);
    $evaluateSecurityAlerts->handle(new SecurityAlertsCollected($securityAlert->source));

    $busFake->assertNothingDispatched();
});
