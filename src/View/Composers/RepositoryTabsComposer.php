<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

readonly class RepositoryTabsComposer
{
    public function __construct(
        private RepositoryFiles $repositoryFiles,
        private Request $request,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $repository = Assert::isInstanceOf($view->getData()['repository'], Repository::class);

        $view->with('tabs', new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY->value, $repository),
                Assert::string($this->translator->get('compass::repository.overview')),
                'compass::icons.home',
                $this->request->routeIs(RouteName::REPOSITORY->value),
                $repository->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_ISSUES->value, $repository),
                Assert::string($this->translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $this->request->routeIs(RouteName::REPOSITORY_ISSUES->value),
                $repository->issues()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_PULL_REQUESTS->value, $repository),
                Assert::string($this->translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $this->request->routeIs(RouteName::REPOSITORY_PULL_REQUESTS->value),
                $repository->pullRequests()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_SECURITY_ALERTS->value, $repository),
                Assert::string($this->translator->get('compass::navigation.security_alerts')),
                'compass::icons.alert',
                $this->request->routeIs(RouteName::REPOSITORY_SECURITY_ALERTS->value),
                $repository->securityAlerts()
                    ->open()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_SITES->value, $repository),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $this->request->routeIs(RouteName::REPOSITORY_SITES->value),
                $repository->sites()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORY_FILES->value, $repository),
                Assert::string($this->translator->get('compass::repository.files')),
                'compass::icons.file-code',
                $this->request->routeIs(RouteName::REPOSITORY_FILES->value, RouteName::REPOSITORY_FILE->value),
                $this->repositoryFiles->collectedFiles($repository)->count(),
            ),
        ]));
    }
}
