<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteEndpoint;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum ConnectionFailure: string implements LabelledEnum
{
    case NO_CONNECTION = 'no_connection';
    case TIMEOUT = 'timeout';

    public function labelKey(): string
    {
        return sprintf('compass::connection-failure.%s', $this->name);
    }
}
