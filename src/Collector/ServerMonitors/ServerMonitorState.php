<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

enum ServerMonitorState: string
{
    case ALERT = 'alert';
    case OK = 'ok';
    case UNKNOWN = 'unknown';
}
