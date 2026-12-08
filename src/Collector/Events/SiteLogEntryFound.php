<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Events;

use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Models\SiteReport;

readonly class SiteLogEntryFound
{
    use SerializesModels;

    public function __construct(
        public SiteReport $siteReport,
        public AlertLevel $alertLevel,
    ) {
    }
}
