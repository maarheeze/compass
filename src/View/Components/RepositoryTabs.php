<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

class RepositoryTabs extends Component
{
    public readonly NavigationTabCollection $tabs;

    public function __construct(
        Repository $repository,
        RepositoryFiles $repositoryFiles,
        Request $request,
        Translator $translator,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->tabs = new NavigationTabCollection([
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY->value, $repository),
                Assert::string($translator->get('compass::repository.overview')),
                'compass::icons.home',
                $request->routeIs(RouteName::REPOSITORY->value),
                $repository->alertsIncludingChildren()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY_ISSUES->value, $repository),
                Assert::string($translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $request->routeIs(RouteName::REPOSITORY_ISSUES->value),
                $repository->issues()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY_PULL_REQUESTS->value, $repository),
                Assert::string($translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $request->routeIs(RouteName::REPOSITORY_PULL_REQUESTS->value),
                $repository->pullRequests()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY_SECURITY_ALERTS->value, $repository),
                Assert::string($translator->get('compass::navigation.security_alerts')),
                'compass::icons.alert',
                $request->routeIs(RouteName::REPOSITORY_SECURITY_ALERTS->value),
                $repository->securityAlerts()
                    ->open()
                    ->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY_SITES->value, $repository),
                Assert::string($translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $request->routeIs(RouteName::REPOSITORY_SITES->value),
                $repository->sites()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORY_FILES->value, $repository),
                Assert::string($translator->get('compass::repository.files')),
                'compass::icons.file-code',
                $request->routeIs(RouteName::REPOSITORY_FILES->value, RouteName::REPOSITORY_FILE->value),
                $repositoryFiles->collectedFiles($repository)->count(),
            ),
        ]);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.page-tabs');
    }
}
