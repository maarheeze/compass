<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ComposerNotAsRequired;
use Maarheeze\Compass\Analyser\Composer\ComposerWarningDetector;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class ComposerWarningEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private ComposerWarningDetector $composerWarningDetector,
    ) {
    }

    public function conditionObservation(Repository $repository): ConditionObservation
    {
        $repository->load('composerJson');

        $observedAt = CarbonImmutable::instance($this->clock->now());

        if (!$this->composerWarningDetector->isApplicable($repository)) {
            return new ConditionObservation(
                new ComposerNotAsRequired(),
                $repository,
                ConditionState::NOT_APPLICABLE,
                null,
                $observedAt,
            );
        }

        $detectedComposerWarning = $this->composerWarningDetector->detect($repository);

        if ($detectedComposerWarning === null) {
            return new ConditionObservation(
                new ComposerNotAsRequired(),
                $repository,
                ConditionState::RESOLVED,
                null,
                $observedAt,
            );
        }

        $this->collectorLogger->debug('Composer not as required', [
            'repository' => $repository->name,
            'composer_warning' => $detectedComposerWarning->name,
        ]);

        return new ConditionObservation(
            new ComposerNotAsRequired(),
            $repository,
            ConditionState::ACTIVE,
            new AlertReason($detectedComposerWarning->labelKey(), null),
            $observedAt,
        );
    }
}
