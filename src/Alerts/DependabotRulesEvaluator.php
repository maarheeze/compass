<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\DependabotComposerConfigDiffers;
use Maarheeze\Compass\Alerts\Types\DependabotNpmConfigDiffers;
use Maarheeze\Compass\Analyser\Dependabot\DependabotRulesChecker;
use Maarheeze\Compass\Analyser\Dependabot\PackageEcosystem;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class DependabotRulesEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private DependabotRulesChecker $dependabotRulesChecker,
    ) {
    }

    public function conditionObservations(Repository $repository): ConditionObservationCollection
    {
        $repository->load(['composerJson', 'dependabotYml']);

        $observedAt = CarbonImmutable::instance($this->clock->now());

        $conditionObservations = new ConditionObservationCollection();

        foreach (PackageEcosystem::cases() as $packageEcosystem) {
            $conditionObservations->push(new ConditionObservation(
                $this->alertType($packageEcosystem),
                $repository,
                $this->observedCondition($repository, $packageEcosystem),
                null,
                $observedAt,
            ));
        }

        return $conditionObservations;
    }

    private function alertType(PackageEcosystem $packageEcosystem): AlertType
    {
        return match ($packageEcosystem) {
            PackageEcosystem::COMPOSER => new DependabotComposerConfigDiffers(),
            PackageEcosystem::NPM => new DependabotNpmConfigDiffers(),
        };
    }

    private function observedCondition(Repository $repository, PackageEcosystem $packageEcosystem): ConditionState
    {
        if (!$this->dependabotRulesChecker->isApplicable($repository, $packageEcosystem)) {
            return ConditionState::NOT_APPLICABLE;
        }

        if ($this->dependabotRulesChecker->breaksRules($repository, $packageEcosystem)) {
            return ConditionState::ACTIVE;
        }

        return ConditionState::RESOLVED;
    }
}
