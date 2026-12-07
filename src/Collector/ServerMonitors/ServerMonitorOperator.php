<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

enum ServerMonitorOperator: string
{
    case GTE = 'gte';
    case LTE = 'lte';

    public function symbol(): string
    {
        return match ($this) {
            self::GTE => '≥',
            self::LTE => '≤',
        };
    }
}
