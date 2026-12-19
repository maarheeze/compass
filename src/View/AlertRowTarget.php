<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

enum AlertRowTarget: string
{
    case ALERT = 'alert';
    case SUBJECT = 'subject';
}
