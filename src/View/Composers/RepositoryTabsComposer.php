<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Http\Requests\RepositoryNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\RepositoryNavigationTab;
use Webmozart\Assert\Assert;

readonly class RepositoryTabsComposer
{
    public function __construct(
        private RepositoryFiles $repositoryFiles,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $repository = Assert::isInstanceOf($view->getData()['repository'], Repository::class);
        $activeRepositoryNavigationTab = Assert::nullOrIsInstanceOf($view->getData()['activeRepositoryNavigationTab'], RepositoryNavigationTab::class);

        $view->with([
            'liveUrl' => $this->liveUrl($repository, $activeRepositoryNavigationTab),
            'tabs' => $this->tabs($repository, $activeRepositoryNavigationTab),
        ]);
    }

    private function liveUrl(Repository $repository, ?RepositoryNavigationTab $activeRepositoryNavigationTab): string
    {
        if ($activeRepositoryNavigationTab === null) {
            return $this->urlGenerator->route(RouteName::LIVE_REPOSITORY_TABS->value, $repository);
        }

        return $this->urlGenerator->route(RouteName::LIVE_REPOSITORY_TABS->value, [
            $repository,
            RepositoryNavigationTabsRequest::ACTIVE_PARAMETER => $activeRepositoryNavigationTab->value,
        ]);
    }

    private function tabs(Repository $repository, ?RepositoryNavigationTab $activeRepositoryNavigationTab): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY->value, $repository),
                Assert::string($this->translator->get('compass::repository.overview')),
                'compass::icons.home',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::OVERVIEW,
                $repository->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_ISSUES->value, $repository),
                Assert::string($this->translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::ISSUES,
                $repository->issues()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_PULL_REQUESTS->value, $repository),
                Assert::string($this->translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::PULL_REQUESTS,
                $repository->pullRequests()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_SECURITY_ALERTS->value, $repository),
                Assert::string($this->translator->get('compass::navigation.security_alerts')),
                'compass::icons.alert',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::SECURITY_ALERTS,
                $repository->securityAlerts()
                    ->open()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_SITES->value, $repository),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::SITES,
                $repository->sites()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_FILES->value, $repository),
                Assert::string($this->translator->get('compass::repository.files')),
                'compass::icons.file-code',
                $activeRepositoryNavigationTab === RepositoryNavigationTab::FILES,
                $this->repositoryFiles->collectedFiles($repository)->count(),
            ),
        ]);
    }
}
