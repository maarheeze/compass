<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

enum ServerMonitorType: string
{
    case CPU_LOAD = 'cpu_load';
    case DISK = 'disk';
    case FREE_MEMORY = 'free_memory';
    case USED_MEMORY = 'used_memory';
}
