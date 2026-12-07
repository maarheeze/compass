<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\ServerMonitors\ConfiguredServerMonitors;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorsCollector;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorSynchroniser;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Server;
use Throwable;

class CollectServerMonitors implements SubjectJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public function __construct(
        public readonly Server $server,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     * @throws Throwable
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Context $context,
        Dispatcher $events,
        ServerMonitorSynchroniser $serverMonitorSynchroniser,
        SourceConfigs $sourceConfigs,
        SourceDrivers $sourceDrivers,
    ): void {
        $serverMonitorsCollector = $sourceDrivers->collector($this->server->source, ServerMonitorsCollector::class);
        $configuredServerMonitors = new ConfiguredServerMonitors($sourceConfigs->get($this->server->source));

        $context->add('server', $this->server->name);

        $collectedServerMonitors = $serverMonitorsCollector->serverMonitors($this->server);
        $serverMonitorSynchroniser->storeServerMonitors(
            $this->server,
            $collectedServerMonitors,
            $configuredServerMonitors->configuredServerMonitors(),
        );

        $collectorLogger->debug('Server monitors collected', ['monitor_count' => $collectedServerMonitors->count()]);

        $events->dispatch(new ServerMonitorsCollected($this->server));
    }

    public function lockKey(): string
    {
        return $this->server->id->toString();
    }

    public function skipsSubject(): bool
    {
        return false;
    }

    public function subject(): AlertSubject&Model
    {
        return $this->server;
    }
}
