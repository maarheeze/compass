<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Models\ServerMonitor;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<ServerMonitor>
 */
class ServerMonitorBuilder extends Builder
{
    public function listed(): ServerMonitorCollection
    {
        return Assert::isInstanceOf($this->orderBy('type')->get(), ServerMonitorCollection::class);
    }
}
