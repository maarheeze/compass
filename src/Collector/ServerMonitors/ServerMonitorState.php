<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum ServerMonitorState: string implements LabelledEnum
{
    case ALERT = 'alert';
    case OK = 'ok';
    case UNKNOWN = 'unknown';

    public function labelKey(): string
    {
        return sprintf('compass::server-monitor-state.%s', $this->name);
    }
}
