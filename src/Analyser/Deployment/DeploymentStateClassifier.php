<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Deployment;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;

readonly class DeploymentStateClassifier
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function classify(Site $site): DeploymentState
    {
        $repository = $site->repository;

        if ($repository === null) {
            return DeploymentState::UNKNOWN;
        }

        if ($site->repository_branch !== $repository->default_branch) {
            return DeploymentState::UNKNOWN;
        }

        $latestDeployment = $site->latestDeployment;

        if ($latestDeployment === null || $latestDeployment->commit_hash === null) {
            return DeploymentState::UNKNOWN;
        }

        if (
            $latestDeployment->commit_hash === $repository->last_commit_sha
            && $latestDeployment->status === DeploymentStatus::SUCCEEDED
        ) {
            return DeploymentState::UP_TO_DATE;
        }

        if ($site->auto_deploy !== true) {
            return DeploymentState::BEHIND;
        }

        return $this->classifyAutoDeployment($site, $repository);
    }

    private function classifyAutoDeployment(Site $site, Repository $repository): DeploymentState
    {
        $graceEndsAt = $repository->last_commit_committed_at->addMinutes($site->auto_deploy_grace_minutes);

        if (CarbonImmutable::instance($this->clock->now())->isBefore($graceEndsAt)) {
            return DeploymentState::DEPLOYING;
        }

        return DeploymentState::DEPLOYMENT_OVERDUE;
    }
}
