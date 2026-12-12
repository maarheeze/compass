<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ComposerLibraryWithLock;
use Maarheeze\Compass\Alerts\Types\ComposerProjectWithoutLock;
use Maarheeze\Compass\Alerts\Types\ComposerTypeMissing;
use Maarheeze\Compass\Alerts\Types\ComposerTypeUnknown;
use Maarheeze\Compass\Analyser\Composer\ComposerWarning;
use Maarheeze\Compass\Analyser\Composer\ComposerWarningDetector;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class ComposerWarningEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private ComposerWarningDetector $composerWarningDetector,
    ) {
    }

    public function conditionObservations(Repository $repository): ConditionObservationCollection
    {
        $repository->load('composerJson');

        $observedAt = CarbonImmutable::instance($this->clock->now());
        $detectedComposerWarning = $this->composerWarningDetector->detect($repository);

        $conditionObservations = new ConditionObservationCollection();

        foreach (ComposerWarning::cases() as $composerWarning) {
            $conditionObservations->push(new ConditionObservation(
                $this->alertType($composerWarning),
                $repository,
                $this->observedCondition($repository, $composerWarning, $detectedComposerWarning),
                null,
                $observedAt,
            ));
        }

        return $conditionObservations;
    }

    private function alertType(ComposerWarning $composerWarning): AlertType
    {
        return match ($composerWarning) {
            ComposerWarning::LIBRARY_WITH_LOCK => new ComposerLibraryWithLock(),
            ComposerWarning::MISSING_TYPE => new ComposerTypeMissing(),
            ComposerWarning::PROJECT_WITHOUT_LOCK => new ComposerProjectWithoutLock(),
            ComposerWarning::UNKNOWN_TYPE => new ComposerTypeUnknown(),
        };
    }

    private function observedCondition(
        Repository $repository,
        ComposerWarning $composerWarning,
        ?ComposerWarning $detectedComposerWarning,
    ): ConditionState {
        if (!$this->composerWarningDetector->isApplicable($repository, $composerWarning)) {
            return ConditionState::NOT_APPLICABLE;
        }

        if ($composerWarning === $detectedComposerWarning) {
            return ConditionState::ACTIVE;
        }

        return ConditionState::RESOLVED;
    }
}
