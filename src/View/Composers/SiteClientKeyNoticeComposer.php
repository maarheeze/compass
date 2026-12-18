<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

readonly class SiteClientKeyNoticeComposer
{
    public function compose(View $view): void
    {
        $siteReport = Assert::isInstanceOf($view->getData()['siteReport'], SiteReport::class);

        $view->with('key', $siteReport->site->clientSettings()->firstOrNew()->key);
    }
}
