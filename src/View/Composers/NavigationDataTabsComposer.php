<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\DataNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\DataNavigationTab;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

readonly class NavigationDataTabsComposer
{
    public function __construct(
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $activeDataNavigationTab = Assert::nullOrIsInstanceOf($view->getData()['activeDataNavigationTab'], DataNavigationTab::class);

        $view->with([
            'liveUrl' => $this->liveUrl($activeDataNavigationTab),
            'tabs' => $this->tabs($activeDataNavigationTab),
        ]);
    }

    private function liveUrl(?DataNavigationTab $activeDataNavigationTab): string
    {
        if ($activeDataNavigationTab === null) {
            return $this->urlGenerator->route(RouteName::LIVE_NAVIGATION_DATA_TABS->value);
        }

        return $this->urlGenerator->route(RouteName::LIVE_NAVIGATION_DATA_TABS->value, [
            DataNavigationTabsRequest::ACTIVE_PARAMETER => $activeDataNavigationTab->value,
        ]);
    }

    private function tabs(?DataNavigationTab $activeDataNavigationTab): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::DASHBOARD->value),
                Assert::string($this->translator->get('compass::navigation.dashboard')),
                'compass::icons.home',
                $activeDataNavigationTab === DataNavigationTab::DASHBOARD,
                null,
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORIES->value),
                Assert::string($this->translator->get('compass::navigation.repositories')),
                'compass::icons.repo',
                $activeDataNavigationTab === DataNavigationTab::REPOSITORIES,
                Repository::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::ISSUES->value),
                Assert::string($this->translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $activeDataNavigationTab === DataNavigationTab::ISSUES,
                Issue::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::PULL_REQUESTS->value),
                Assert::string($this->translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $activeDataNavigationTab === DataNavigationTab::PULL_REQUESTS,
                PullRequest::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITES->value),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $activeDataNavigationTab === DataNavigationTab::SITES,
                Site::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SERVERS->value),
                Assert::string($this->translator->get('compass::navigation.servers')),
                'compass::icons.server',
                $activeDataNavigationTab === DataNavigationTab::SERVERS,
                Server::query()->count(),
            ),
        ]);
    }
}
