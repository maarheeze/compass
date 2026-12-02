<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Runs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Models\SiteClientSettings;

class InspectRequestingSite implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public function __construct(
        public readonly string $key,
    ) {
    }

    public function handle(RunRecorder $runRecorder): void
    {
        $requestingSiteClientSettings = SiteClientSettings::query()
            ->where('key', $this->key)
            ->first();

        if (!$requestingSiteClientSettings instanceof SiteClientSettings) {
            return;
        }

        $runRecorder->startSiteInspection($requestingSiteClientSettings->site);
    }
}
