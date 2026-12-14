<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\DependabotComposerNotAsRequired;
use Maarheeze\Compass\Alerts\Types\DependabotNpmNotAsRequired;
use Maarheeze\Compass\Analyser\Dependabot\DependabotCoverageChecker;
use Maarheeze\Compass\Analyser\Dependabot\DependabotNotAsRequiredCause;
use Maarheeze\Compass\Analyser\Dependabot\DependabotRulesChecker;
use Maarheeze\Compass\Analyser\Dependabot\PackageEcosystem;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class DependabotNotAsRequiredEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private DependabotCoverageChecker $dependabotCoverageChecker,
        private DependabotRulesChecker $dependabotRulesChecker,
    ) {
    }

    public function conditionObservations(Repository $repository): ConditionObservationCollection
    {
        $repository->load(['composerJson', 'dependabotYml']);

        $observedAt = CarbonImmutable::instance($this->clock->now());

        $conditionObservations = new ConditionObservationCollection();

        foreach (PackageEcosystem::cases() as $packageEcosystem) {
            $conditionObservations->push($this->conditionObservation($repository, $packageEcosystem, $observedAt));
        }

        return $conditionObservations;
    }

    private function alertType(PackageEcosystem $packageEcosystem): AlertType
    {
        return match ($packageEcosystem) {
            PackageEcosystem::COMPOSER => new DependabotComposerNotAsRequired(),
            PackageEcosystem::NPM => new DependabotNpmNotAsRequired(),
        };
    }

    private function cause(Repository $repository, PackageEcosystem $packageEcosystem): ?DependabotNotAsRequiredCause
    {
        return match (true) {
            $repository->dependabotYml?->is_readable === false => DependabotNotAsRequiredCause::UNREADABLE_FILE,
            $this->dependabotCoverageChecker->isUncovered($repository, $packageEcosystem) => DependabotNotAsRequiredCause::MISSING_ENTRY,
            $this->dependabotRulesChecker->breaksRules($repository, $packageEcosystem) => DependabotNotAsRequiredCause::BROKEN_RULE,
            default => null,
        };
    }

    private function conditionObservation(
        Repository $repository,
        PackageEcosystem $packageEcosystem,
        CarbonImmutable $observedAt,
    ): ConditionObservation {
        if (!$this->dependabotCoverageChecker->isRequired($repository, $packageEcosystem)) {
            return new ConditionObservation(
                $this->alertType($packageEcosystem),
                $repository,
                ConditionState::NOT_APPLICABLE,
                null,
                $observedAt,
            );
        }

        $cause = $this->cause($repository, $packageEcosystem);

        if ($cause === null) {
            return new ConditionObservation(
                $this->alertType($packageEcosystem),
                $repository,
                ConditionState::RESOLVED,
                null,
                $observedAt,
            );
        }

        $this->collectorLogger->debug('Dependabot not as required', [
            'repository' => $repository->name,
            'package_ecosystem' => $packageEcosystem->value,
            'cause' => $cause->name,
        ]);

        return new ConditionObservation(
            $this->alertType($packageEcosystem),
            $repository,
            ConditionState::ACTIVE,
            new AlertReason($cause->labelKey(), null),
            $observedAt,
        );
    }
}
