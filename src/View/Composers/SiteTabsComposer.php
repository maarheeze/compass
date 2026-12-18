<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Analyser\Processes\ScheduledTaskFinder;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\SiteNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\SiteNavigationTab;
use Webmozart\Assert\Assert;

readonly class SiteTabsComposer
{
    public function __construct(
        private ScheduledTaskFinder $scheduledTaskFinder,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $site = Assert::isInstanceOf($view->getData()['site'], Site::class);
        $activeSiteNavigationTab = Assert::nullOrIsInstanceOf($view->getData()['activeSiteNavigationTab'], SiteNavigationTab::class);

        $view->with([
            'liveUrl' => $this->liveUrl($site, $activeSiteNavigationTab),
            'tabs' => $this->tabs($site, $activeSiteNavigationTab),
        ]);
    }

    private function liveUrl(Site $site, ?SiteNavigationTab $activeSiteNavigationTab): string
    {
        if ($activeSiteNavigationTab === null) {
            return $this->urlGenerator->route(RouteName::LIVE_SITE_TABS->value, $site);
        }

        return $this->urlGenerator->route(RouteName::LIVE_SITE_TABS->value, [
            $site,
            SiteNavigationTabsRequest::ACTIVE_PARAMETER => $activeSiteNavigationTab->value,
        ]);
    }

    private function tabs(Site $site, ?SiteNavigationTab $activeSiteNavigationTab): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE->value, $site),
                Assert::string($this->translator->get('compass::site.overview')),
                'compass::icons.home',
                $activeSiteNavigationTab === SiteNavigationTab::OVERVIEW,
                $site->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE_ENDPOINTS->value, $site),
                Assert::string($this->translator->get('compass::site.endpoints')),
                'compass::icons.eye',
                $activeSiteNavigationTab === SiteNavigationTab::ENDPOINTS,
                SiteEndpoint::query()->ofSite($site)->count() + $site->endpointChecks()
                    ->inactive()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITE_SCHEDULED_TASKS->value, $site),
                Assert::string($this->translator->get('compass::site.scheduled_tasks')),
                'compass::icons.history',
                $activeSiteNavigationTab === SiteNavigationTab::SCHEDULED_TASKS,
                $this->scheduledTaskFinder->scheduledTasks($site)->count(),
            ),
        ]);
    }
}
