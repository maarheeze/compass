<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\NpmWithoutLock;
use Maarheeze\Compass\Analyser\Npm\NpmWarning;
use Maarheeze\Compass\Analyser\Npm\NpmWarningDetector;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class NpmWarningEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private NpmWarningDetector $npmWarningDetector,
    ) {
    }

    public function conditionObservations(Repository $repository): ConditionObservationCollection
    {
        $repository->load('packageJson');

        $observedAt = CarbonImmutable::instance($this->clock->now());
        $detectedNpmWarning = $this->npmWarningDetector->detect($repository);

        $conditionObservations = new ConditionObservationCollection();

        foreach (NpmWarning::cases() as $npmWarning) {
            $conditionObservations->push(new ConditionObservation(
                $this->alertType($npmWarning),
                $repository,
                $this->observedCondition($repository, $npmWarning, $detectedNpmWarning),
                null,
                $observedAt,
            ));
        }

        return $conditionObservations;
    }

    private function alertType(NpmWarning $npmWarning): AlertType
    {
        return match ($npmWarning) {
            NpmWarning::WITHOUT_LOCK => new NpmWithoutLock(),
        };
    }

    private function observedCondition(
        Repository $repository,
        NpmWarning $npmWarning,
        ?NpmWarning $detectedNpmWarning,
    ): ConditionState {
        if (!$this->npmWarningDetector->isApplicable($repository, $npmWarning)) {
            return ConditionState::NOT_APPLICABLE;
        }

        if ($npmWarning === $detectedNpmWarning) {
            return ConditionState::ACTIVE;
        }

        return ConditionState::RESOLVED;
    }
}
