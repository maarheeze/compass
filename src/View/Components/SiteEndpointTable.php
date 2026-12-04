<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collections\SiteEndpointCheckCollection;
use Maarheeze\Compass\Collections\SiteEndpointCollection;
use Maarheeze\Compass\Models\Site;

class SiteEndpointTable extends Component
{
    public readonly SiteEndpointCollection $downSiteEndpoints;
    public readonly SiteEndpointCollection $notDownSiteEndpoints;

    public function __construct(
        public readonly Site $site,
        SiteEndpointCollection $reportedSiteEndpoints,
        public readonly SiteEndpointCheckCollection $inactiveSiteEndpointChecks,
        private readonly ViewFactory $view,
    ) {
        $this->downSiteEndpoints = $reportedSiteEndpoints->down();
        $this->notDownSiteEndpoints = $reportedSiteEndpoints->notDown();
    }

    public function render(): View
    {
        return $this->view->make('compass::components.site-endpoint-table');
    }
}
