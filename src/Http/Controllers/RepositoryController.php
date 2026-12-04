<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Analyser\Composer\RepositoryKindClassifier;
use Maarheeze\Compass\Analyser\Dependabot\DependabotRulesChecker;
use Maarheeze\Compass\Collector\Repositories\MissingRepositoryResolver;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\Requests\RepositoryFilterRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Throwable;

readonly class RepositoryController
{
    public function __construct(
        private DependabotRulesChecker $dependabotRulesChecker,
        private IssueTypeOrder $issueTypeOrder,
        private ItemsPerPage $itemsPerPage,
        private MissingRepositoryResolver $missingRepositoryResolver,
        private Redirector $redirector,
        private RepositoryKindClassifier $repositoryKindClassifier,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function delete(Repository $repository): RedirectResponse
    {
        $this->missingRepositoryResolver->delete($repository);

        return $this->redirector->route(RouteName::DASHBOARD);
    }

    public function ignore(Repository $repository): RedirectResponse
    {
        $this->missingRepositoryResolver->ignore($repository);

        return $this->redirector->route(RouteName::DASHBOARD);
    }

    public function index(RepositoryFilterRequest $repositoryFilterRequest): View
    {
        $repositoryFilter = $repositoryFilterRequest->repositoryFilter();

        return $this->view->make('compass::repositories.index', [
            'kindFilter' => $repositoryFilter->kindFilter(Repository::query(), $this->repositoryKindClassifier, $this->translator),
            'repositories' => $repositoryFilter
                ->repositories(Repository::query())
                ->listedPage($this->itemsPerPage),
            'visibilityFilter' => $repositoryFilter->visibilityFilter(Repository::query(), $this->translator),
        ]);
    }

    public function show(Repository $repository): View
    {
        return $this->view->make('compass::repositories.show', [
            'alertChecks' => AlertCheck::query()->ofSubject($repository)->listed(),
            'alerts' => $repository
                ->alerts()
                ->notDone()
                ->listed(),
            'dependabotRulesBroken' => $this->dependabotRulesChecker->breaksAnyRule($repository),
            'developmentPackages' => ComposerJsonPackage::query()
                ->ofRepository($repository)
                ->development()
                ->listed(),
            'issues' => $repository->issues()->listed($this->issueTypeOrder),
            'kind' => $this->repositoryKindClassifier->classify($repository),
            'lockedPackages' => ComposerLockPackage::query()->ofRepository($repository)->listed(),
            'npmDevelopmentPackages' => PackageJsonPackage::query()
                ->ofRepository($repository)
                ->development()
                ->listed(),
            'npmLockedPackages' => PackageLockPackage::query()->ofRepository($repository)->listed(),
            'npmProductionPackages' => PackageJsonPackage::query()
                ->ofRepository($repository)
                ->production()
                ->listed(),
            'productionPackages' => ComposerJsonPackage::query()
                ->ofRepository($repository)
                ->production()
                ->listed(),
            'pullRequests' => $repository->pullRequests()->listed(),
            'recentAlertsUrl' => $this->urlGenerator->route(
                RouteName::ALERTS->value,
                AlertHistoryEntryFilter::repositoryRouteParameters($repository),
            ),
            'repository' => $repository,
            'sites' => $repository->sites()->listed(),
        ]);
    }
}
