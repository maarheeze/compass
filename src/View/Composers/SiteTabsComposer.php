<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maarheeze\Compass\Analyser\Processes\ScheduledTaskFinder;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

readonly class SiteTabsComposer
{
    public function __construct(
        private Request $request,
        private ScheduledTaskFinder $scheduledTaskFinder,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $site = Assert::isInstanceOf($view->getData()['site'], Site::class);

        $view->with('tabs', new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE->value, $site),
                Assert::string($this->translator->get('compass::site.overview')),
                'compass::icons.home',
                $this->request->routeIs(RouteName::SITE->value),
                $site->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE_ENDPOINTS->value, $site),
                Assert::string($this->translator->get('compass::site.endpoints')),
                'compass::icons.eye',
                $this->request->routeIs(RouteName::SITE_ENDPOINTS->value, RouteName::SITE_ENDPOINT_CHECKS->value),
                SiteEndpoint::query()->ofSite($site)->count() + $site->endpointChecks()
                    ->inactive()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE_SCHEDULED_TASKS->value, $site),
                Assert::string($this->translator->get('compass::site.scheduled_tasks')),
                'compass::icons.history',
                $this->request->routeIs(RouteName::SITE_SCHEDULED_TASKS->value),
                $this->scheduledTaskFinder->scheduledTasks($site)->count(),
            ),
        ]));
    }
}
