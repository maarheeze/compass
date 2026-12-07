<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorsCollector;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\Server;
use Webmozart\Assert\Assert;

class CollectServerMonitorsOfServers implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function __construct(
        private readonly string $source,
    ) {
    }

    public function handle(
        CollectorLogger $collectorLogger,
        SourceDrivers $sourceDrivers,
    ): void {
        $sourceDrivers->collector($this->source, ServerMonitorsCollector::class);

        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $serverOfSourceChunks = Server::query()
            ->ofSource($this->source)
            ->lazyById()
            ->chunk(100);

        foreach ($serverOfSourceChunks as $serversOfSource) {
            $collectServerMonitorsJobs = [];

            foreach ($serversOfSource as $serverOfSource) {
                $collectServerMonitorsJobs[] = new CollectServerMonitors($serverOfSource);

                $collectorLogger->debug('Server monitors collection queued', ['server' => $serverOfSource->name]);
            }

            $batch->add($collectServerMonitorsJobs);
        }
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
