<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Http\Response;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\SiteEndpoint\EvaluateSiteEndpointDown;
use Maarheeze\Compass\Alerts\Types\SiteEndpointDown;
use Maarheeze\Compass\Collector\Events\SiteEndpointChecked;
use Maarheeze\Compass\Collector\SiteEndpoint\ConnectionFailure;
use Maarheeze\Compass\Collector\SiteEndpoint\SiteEndpointState;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

test('handle observes the endpoint down at the check for a failed check', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => false]))
        ->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create(['state' => SiteEndpointState::DOWN]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($siteEndpoint, $siteEndpointCheck): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($siteEndpoint, $siteEndpointCheck): bool {
                return $conditionObservation->alertType instanceof SiteEndpointDown
                    && $conditionObservation->subject === $siteEndpoint
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->observedAt->equalTo($siteEndpointCheck->created_at);
            });
        },
    );
});

test('handle observes the endpoint no longer down at the check for a service unavailable check during maintenance mode', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => true]))
        ->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'state' => SiteEndpointState::DOWN,
        'status_code' => Response::HTTP_SERVICE_UNAVAILABLE,
    ]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($siteEndpoint, $siteEndpointCheck): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($siteEndpoint, $siteEndpointCheck): bool {
                return $conditionObservation->alertType instanceof SiteEndpointDown
                    && $conditionObservation->subject === $siteEndpoint
                    && $conditionObservation->condition === ConditionState::RESOLVED
                    && $conditionObservation->observedAt->equalTo($siteEndpointCheck->created_at);
            });
        },
    );
});

test('handle observes the endpoint down at the check for another failed check during maintenance mode', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => true]))
        ->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'state' => SiteEndpointState::DOWN,
        'status_code' => Response::HTTP_INTERNAL_SERVER_ERROR,
    ]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($siteEndpoint, $siteEndpointCheck): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($siteEndpoint, $siteEndpointCheck): bool {
                return $conditionObservation->alertType instanceof SiteEndpointDown
                    && $conditionObservation->subject === $siteEndpoint
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->observedAt->equalTo($siteEndpointCheck->created_at);
            });
        },
    );
});

test('handle observes the endpoint no longer down at the check for an up check', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create(['state' => SiteEndpointState::UP]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($siteEndpoint, $siteEndpointCheck): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($siteEndpoint, $siteEndpointCheck): bool {
                return $conditionObservation->alertType instanceof SiteEndpointDown
                    && $conditionObservation->subject === $siteEndpoint
                    && $conditionObservation->condition === ConditionState::RESOLVED
                    && $conditionObservation->observedAt->equalTo($siteEndpointCheck->created_at);
            });
        },
    );
});

test('handle gives the status code as the reason for a failed check with a response', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => false]))
        ->create();
    $statusCode = fake()->numberBetween(300, 599);
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'state' => SiteEndpointState::DOWN,
        'status_code' => $statusCode,
        'connection_failure' => null,
    ]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($statusCode): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($statusCode): bool {
                return $conditionObservation->reason?->translationKey === 'compass::alert-reason.status'
                    && $conditionObservation->reason->value === sprintf('%d', $statusCode);
            });
        },
    );
});

test('handle gives the connection failure as the reason for a failed check without a response', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => false]))
        ->create();
    $connectionFailure = Assert::isInstanceOf(fake()->randomElement(ConnectionFailure::cases()), ConnectionFailure::class);
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'state' => SiteEndpointState::DOWN,
        'status_code' => null,
        'connection_failure' => $connectionFailure,
    ]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($connectionFailure): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($connectionFailure): bool {
                return $conditionObservation->reason?->translationKey === $connectionFailure->labelKey()
                    && $conditionObservation->reason->value === null;
            });
        },
    );
});

test('handle gives no reason for an up check', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create(['state' => SiteEndpointState::UP]);

    $evaluateDownSiteEndpoint = $this->application()->make(EvaluateSiteEndpointDown::class);
    $evaluateDownSiteEndpoint->handle(new SiteEndpointChecked($siteEndpoint, $siteEndpointCheck));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
                return $conditionObservation->reason === null;
            });
        },
    );
});
