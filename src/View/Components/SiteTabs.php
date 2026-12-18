<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\SiteNavigationTab;

class SiteTabs extends Component
{
    public readonly ?SiteNavigationTab $activeSiteNavigationTab;

    public function __construct(
        public readonly Site $site,
        Request $request,
        private readonly ViewFactory $view,
    ) {
        $this->activeSiteNavigationTab = SiteNavigationTab::activeOn($request);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.site-tabs');
    }
}
