<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Analyser\Processes\ScheduledTaskFinder;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

class SiteTabs extends Component
{
    public readonly NavigationTabCollection $tabs;

    public function __construct(
        Site $site,
        Request $request,
        ScheduledTaskFinder $scheduledTaskFinder,
        Translator $translator,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->tabs = new NavigationTabCollection([
            new NavigationTab(
                $urlGenerator->route(RouteName::SITE->value, $site),
                Assert::string($translator->get('compass::site.overview')),
                'compass::icons.home',
                $request->routeIs(RouteName::SITE->value),
                Alert::query()
                    ->ofSite($site)
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::SITE_ENDPOINTS->value, $site),
                Assert::string($translator->get('compass::site.endpoints')),
                'compass::icons.eye',
                $request->routeIs(RouteName::SITE_ENDPOINTS->value, RouteName::SITE_ENDPOINT_CHECKS->value),
                SiteEndpoint::query()->ofSite($site)->count() + $site->endpointChecks()
                    ->inactive()
                    ->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::SITE_SCHEDULED_TASKS->value, $site),
                Assert::string($translator->get('compass::site.scheduled_tasks')),
                'compass::icons.history',
                $request->routeIs(RouteName::SITE_SCHEDULED_TASKS->value),
                $scheduledTaskFinder->scheduledTasks($site)->count(),
            ),
        ]);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.page-tabs');
    }
}
