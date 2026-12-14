<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\SecurityAlertEvaluator;
use Maarheeze\Compass\Alerts\Types\SecurityAlertCritical;
use Maarheeze\Compass\Alerts\Types\SecurityAlertWarning;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Models\SecurityAlert;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('condition observations observe the alert type of the severity active now for an open security alert', function (
    SecurityAlertSeverity $severity,
    string $alertTypeClass,
): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $securityAlert = SecurityAlert::factory()->create(['severity' => $severity]);

    $securityAlertEvaluator = $this->application()->make(SecurityAlertEvaluator::class);
    $conditionObservations = $securityAlertEvaluator->conditionObservations($securityAlert);

    $conditionObservationOfSeverity = Assert::isInstanceOf(
        $conditionObservations->first(static function (ConditionObservation $conditionObservation) use ($alertTypeClass): bool {
            return $conditionObservation->alertType instanceof $alertTypeClass;
        }),
        ConditionObservation::class,
    );
    expect($conditionObservationOfSeverity->subject)
        ->toBe($securityAlert)
        ->and($conditionObservationOfSeverity->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservationOfSeverity->observedAt->equalTo($now))
        ->toBeTrue();
})->with([
    'critical' => [SecurityAlertSeverity::CRITICAL, SecurityAlertCritical::class],
    'high' => [SecurityAlertSeverity::HIGH, SecurityAlertCritical::class],
    'medium' => [SecurityAlertSeverity::MEDIUM, SecurityAlertWarning::class],
    'low' => [SecurityAlertSeverity::LOW, SecurityAlertWarning::class],
]);

test('condition observations give the summary of an open security alert as the reason', function (): void {
    $securityAlert = SecurityAlert::factory()->create(['severity' => SecurityAlertSeverity::CRITICAL]);

    $securityAlertEvaluator = $this->application()->make(SecurityAlertEvaluator::class);
    $conditionObservations = $securityAlertEvaluator->conditionObservations($securityAlert);

    $conditionObservationOfSeverity = Assert::isInstanceOf(
        $conditionObservations->first(static function (ConditionObservation $conditionObservation): bool {
            return $conditionObservation->alertType instanceof SecurityAlertCritical;
        }),
        ConditionObservation::class,
    );
    expect($conditionObservationOfSeverity->reason)
        ->toEqual(new AlertReason('compass::alert-reason.summary', $securityAlert->summary));
});

test('condition observations observe the alert type of the severity resolved for a closed security alert', function (): void {
    $securityAlert = SecurityAlert::factory()->create([
        'severity' => SecurityAlertSeverity::MEDIUM,
        'closed_at' => fake()->dateTime(),
    ]);

    $securityAlertEvaluator = $this->application()->make(SecurityAlertEvaluator::class);
    $conditionObservations = $securityAlertEvaluator->conditionObservations($securityAlert);

    $conditionObservationOfSeverity = Assert::isInstanceOf(
        $conditionObservations->first(static function (ConditionObservation $conditionObservation): bool {
            return $conditionObservation->alertType instanceof SecurityAlertWarning;
        }),
        ConditionObservation::class,
    );
    expect($conditionObservationOfSeverity->condition)
        ->toBe(ConditionState::RESOLVED);
});

test('condition observations observe the alert type of the other severities as not applicable', function (
    SecurityAlertSeverity $severity,
    string $otherAlertTypeClass,
): void {
    $securityAlert = SecurityAlert::factory()->create(['severity' => $severity]);

    $securityAlertEvaluator = $this->application()->make(SecurityAlertEvaluator::class);
    $conditionObservations = $securityAlertEvaluator->conditionObservations($securityAlert);

    $conditionObservationOfOtherSeverities = Assert::isInstanceOf(
        $conditionObservations->first(static function (ConditionObservation $conditionObservation) use ($otherAlertTypeClass): bool {
            return $conditionObservation->alertType instanceof $otherAlertTypeClass;
        }),
        ConditionObservation::class,
    );
    expect($conditionObservationOfOtherSeverities->condition)
        ->toBe(ConditionState::NOT_APPLICABLE);
})->with([
    'critical' => [SecurityAlertSeverity::CRITICAL, SecurityAlertWarning::class],
    'low' => [SecurityAlertSeverity::LOW, SecurityAlertCritical::class],
]);
