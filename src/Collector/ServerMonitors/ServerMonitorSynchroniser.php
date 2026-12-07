<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collections\ConfiguredServerMonitorCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Server;
use Psr\Clock\ClockInterface;
use Throwable;

readonly class ServerMonitorSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private ConnectionInterface $connection,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function storeServerMonitors(
        Server $server,
        CollectedServerMonitorCollection $collectedServerMonitors,
        ConfiguredServerMonitorCollection $configuredServerMonitors,
    ): void {
        $this->connection->transaction(function () use (
            $server,
            $collectedServerMonitors,
            $configuredServerMonitors,
        ): void {
            $droppedServerMonitors = $server->monitors()
                ->whereNotIn('external_id', $collectedServerMonitors->externalIds())
                ->get();

            foreach ($droppedServerMonitors as $droppedServerMonitor) {
                $droppedServerMonitor->delete();

                $this->collectorLogger->debug('Server monitor deleted', [
                    'external_id' => $droppedServerMonitor->external_id,
                ]);
            }

            foreach ($collectedServerMonitors as $collectedServerMonitor) {
                $this->storeServerMonitor($server, $collectedServerMonitor);
            }

            $this->storeRequiredServerMonitors($server, $configuredServerMonitors);

            $server->monitors_collected_at = CarbonImmutable::instance($this->clock->now());
            $server->save();
        });
    }

    private function storeRequiredServerMonitors(
        Server $server,
        ConfiguredServerMonitorCollection $configuredServerMonitors,
    ): void {
        $server->requiredMonitors()->delete();

        foreach ($configuredServerMonitors as $configuredServerMonitor) {
            $server->requiredMonitors()->create([
                'type' => $configuredServerMonitor->type,
                'operator' => $configuredServerMonitor->operator,
                'threshold' => $configuredServerMonitor->threshold,
            ]);
        }

        $this->collectorLogger->debug('Required server monitors stored', [
            'required_monitor_count' => $configuredServerMonitors->count(),
        ]);
    }

    private function storeServerMonitor(Server $server, CollectedServerMonitor $collectedServerMonitor): void
    {
        $serverMonitor = $server->monitors()->firstOrNew(['external_id' => $collectedServerMonitor->externalId]);
        $serverMonitor->type = $collectedServerMonitor->type;
        $serverMonitor->operator = $collectedServerMonitor->operator;
        $serverMonitor->threshold = $collectedServerMonitor->threshold;
        $serverMonitor->state = $collectedServerMonitor->state;

        if (!$serverMonitor->exists) {
            $this->collectorLogger->debug('Server monitor created', [
                'external_id' => $collectedServerMonitor->externalId,
            ]);
        }

        $serverMonitor->save();
    }
}
