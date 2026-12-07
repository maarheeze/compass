<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<RequiredServerMonitor>
 */
class RequiredServerMonitorBuilder extends Builder
{
    public function listed(): RequiredServerMonitorCollection
    {
        return Assert::isInstanceOf($this->orderBy('type')->get(), RequiredServerMonitorCollection::class);
    }
}
