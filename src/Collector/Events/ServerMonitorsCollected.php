<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Events;

use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Models\Server;

readonly class ServerMonitorsCollected
{
    use SerializesModels;

    public function __construct(
        public Server $server,
    ) {
    }
}
