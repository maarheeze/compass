<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Site;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Types\SiteDeploymentFailed;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;

readonly class EvaluateSiteDeploymentFailed implements ShouldQueue
{
    public function __construct(
        private ClockInterface $clock,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(SitesCollected $sitesCollected): void
    {
        $observedAt = CarbonImmutable::instance($this->clock->now());

        $siteChunks = Site::query()
            ->ofSource($sitesCollected->source)
            ->with('latestDeployment')
            ->lazyById()
            ->chunk(100);

        foreach ($siteChunks as $sites) {
            $conditionObservations = new ConditionObservationCollection();

            foreach ($sites as $site) {
                $observedCondition = $this->observedCondition($site);

                if ($observedCondition === null) {
                    continue;
                }

                $conditionObservations->push(new ConditionObservation(
                    new SiteDeploymentFailed(),
                    $site,
                    $observedCondition,
                    null,
                    $observedAt,
                ));
            }

            if ($conditionObservations->isEmpty()) {
                continue;
            }

            $this->dispatcher->dispatch(new HandleConditionObservations($conditionObservations));
        }
    }

    private function observedCondition(Site $site): ?ConditionState
    {
        return match ($site->latestDeployment?->status) {
            DeploymentStatus::FAILED => ConditionState::ACTIVE,
            DeploymentStatus::SUCCEEDED => ConditionState::RESOLVED,
            DeploymentStatus::CANCELLED,
            DeploymentStatus::QUEUED,
            DeploymentStatus::RUNNING => null,
            null => ConditionState::NOT_APPLICABLE,
        };
    }
}
