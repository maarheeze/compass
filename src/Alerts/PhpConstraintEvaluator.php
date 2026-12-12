<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ComposerPhpConstraintBelowSites;
use Maarheeze\Compass\Analyser\Composer\PhpConstraintChecker;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class PhpConstraintEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private PhpConstraintChecker $phpConstraintChecker,
    ) {
    }

    public function conditionObservation(Repository $repository): ConditionObservation
    {
        return new ConditionObservation(
            new ComposerPhpConstraintBelowSites(),
            $repository,
            $this->observedCondition($repository),
            null,
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(Repository $repository): ConditionState
    {
        if (!$this->phpConstraintChecker->isApplicable($repository)) {
            return ConditionState::NOT_APPLICABLE;
        }

        if (!$this->phpConstraintChecker->allowsLowerThanSites($repository)) {
            return ConditionState::RESOLVED;
        }

        $this->collectorLogger->debug('PHP constraint lower than the sites run', [
            'repository_id' => $repository->id,
            'php_constraint' => $repository->composerJson?->php_constraint,
            'lowest_site_php_version' => $repository->sites->lowestPhpVersion(),
        ]);

        return ConditionState::ACTIVE;
    }
}
