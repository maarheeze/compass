<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\History\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Scopes\RegisteredAlertTypes;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

class PruneHistory implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function handle(
        ClockInterface $clock,
        CollectorLogger $collectorLogger,
        ConfigurationRepository $config,
    ): void {
        $historyDays = $config->integer('compass.history_days');
        $prunedBefore = CarbonImmutable::instance($clock->now())->subDays($historyDays);

        $deletedSiteEndpointCheckCount = SiteEndpointCheck::query()
            ->createdBefore($prunedBefore)
            ->delete();
        $deletedRunCount = Run::query()
            ->createdBefore($prunedBefore)
            ->delete();
        $deletedAlertCount = Alert::query()
            ->withoutGlobalScope(RegisteredAlertTypes::class)
            ->done()
            ->doneBefore($prunedBefore)
            ->delete();
        $closedSecurityAlertsWithoutAnyAlert = SecurityAlert::query()
            ->closed()
            ->withoutAnyAlert()
            ->get();

        foreach ($closedSecurityAlertsWithoutAnyAlert as $closedSecurityAlertWithoutAnyAlert) {
            $closedSecurityAlertWithoutAnyAlert->delete();
        }

        $collectorLogger->debug('History pruned', [
            'history_days' => $historyDays,
            'pruned_before' => $prunedBefore->toIso8601String(),
            'site_endpoint_checks' => Assert::integer($deletedSiteEndpointCheckCount),
            'runs' => Assert::integer($deletedRunCount),
            'alerts' => Assert::integer($deletedAlertCount),
            'security_alerts' => $closedSecurityAlertsWithoutAnyAlert->count(),
        ]);
    }

    public function lockKey(): string
    {
        return TaskType::HISTORY->value;
    }
}
