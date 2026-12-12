<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

enum AlertAction: string
{
    case CHANGE_REASON = 'change-reason';
    case OPEN = 'open';
    case RECUR = 'recur';
    case RESOLVE = 'resolve';
}
