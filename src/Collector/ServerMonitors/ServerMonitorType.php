<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum ServerMonitorType: string implements LabelledEnum
{
    case CPU_LOAD = 'cpu_load';
    case DISK = 'disk';
    case FREE_MEMORY = 'free_memory';
    case USED_MEMORY = 'used_memory';

    public function labelKey(): string
    {
        return sprintf('compass::server-monitor-type.%s', $this->name);
    }
}
