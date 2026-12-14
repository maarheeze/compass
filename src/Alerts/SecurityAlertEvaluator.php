<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\SecurityAlertCritical;
use Maarheeze\Compass\Alerts\Types\SecurityAlertWarning;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Models\SecurityAlert;
use Psr\Clock\ClockInterface;

readonly class SecurityAlertEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservations(SecurityAlert $securityAlert): ConditionObservationCollection
    {
        $observedAt = CarbonImmutable::instance($this->clock->now());
        [$alertTypeOfSeverity, $alertTypeOfOtherSeverities] = match ($securityAlert->severity) {
            SecurityAlertSeverity::CRITICAL,
            SecurityAlertSeverity::HIGH => [new SecurityAlertCritical(), new SecurityAlertWarning()],
            SecurityAlertSeverity::MEDIUM,
            SecurityAlertSeverity::LOW => [new SecurityAlertWarning(), new SecurityAlertCritical()],
        };

        return new ConditionObservationCollection([
            $this->conditionObservationOfSeverity($alertTypeOfSeverity, $securityAlert, $observedAt),
            new ConditionObservation(
                $alertTypeOfOtherSeverities,
                $securityAlert,
                ConditionState::NOT_APPLICABLE,
                null,
                $observedAt,
            ),
        ]);
    }

    private function conditionObservationOfSeverity(
        AlertType $alertTypeOfSeverity,
        SecurityAlert $securityAlert,
        CarbonImmutable $observedAt,
    ): ConditionObservation {
        if ($securityAlert->closed_at !== null) {
            return new ConditionObservation(
                $alertTypeOfSeverity,
                $securityAlert,
                ConditionState::RESOLVED,
                null,
                $observedAt,
            );
        }

        return new ConditionObservation(
            $alertTypeOfSeverity,
            $securityAlert,
            ConditionState::ACTIVE,
            new AlertReason('compass::alert-reason.summary', $securityAlert->summary),
            $observedAt,
        );
    }
}
