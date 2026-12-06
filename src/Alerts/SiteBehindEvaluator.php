<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\SiteBehind;
use Maarheeze\Compass\Analyser\Deployment\DeploymentState;
use Maarheeze\Compass\Analyser\Deployment\DeploymentStateClassifier;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

readonly class SiteBehindEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private DeploymentStateClassifier $deploymentStateClassifier,
        private SourceConfigs $sourceConfigs,
    ) {
    }

    public function conditionObservation(Site $site): ?ConditionObservation
    {
        $observedCondition = $this->observedCondition($site);

        if ($observedCondition === null) {
            return null;
        }

        return new ConditionObservation(
            new SiteBehind(),
            $site,
            $observedCondition,
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedBehindCondition(Site $site): ?ConditionState
    {
        if (!$this->sourceConfigs->has($site->source)) {
            $this->collectorLogger->debug('Site behind not observed, the source of the site is not configured', [
                'site_id' => $site->id,
                'source' => $site->source,
            ]);

            return null;
        }

        $repository = Assert::isInstanceOf($site->repository, Repository::class);
        $behindGraceMinutes = $this->sourceConfigs
            ->get($site->source)
            ->integerSetting('behind_grace_minutes');
        $behindGraceEndsAt = $repository->last_commit_committed_at->addMinutes($behindGraceMinutes);

        if (CarbonImmutable::instance($this->clock->now())->isBefore($behindGraceEndsAt)) {
            $this->collectorLogger->debug('Site behind not observed, the latest commit is within the grace', [
                'site_id' => $site->id,
                'source' => $site->source,
                'behind_grace_minutes' => $behindGraceMinutes,
                'behind_grace_ends_at' => $behindGraceEndsAt->toIso8601String(),
            ]);

            return null;
        }

        return ConditionState::ACTIVE;
    }

    private function observedCondition(Site $site): ?ConditionState
    {
        return match ($this->deploymentStateClassifier->classify($site)) {
            DeploymentState::BEHIND => $this->observedBehindCondition($site),
            DeploymentState::UNKNOWN => ConditionState::NOT_APPLICABLE,
            DeploymentState::DEPLOYING,
            DeploymentState::DEPLOYMENT_OVERDUE,
            DeploymentState::UP_TO_DATE => ConditionState::RESOLVED,
        };
    }
}
