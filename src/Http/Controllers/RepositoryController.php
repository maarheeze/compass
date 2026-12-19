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
use Maarheeze\Compass\Collector\Repositories\MissingRepositoryResolver;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\Requests\RepositoryFilterRequest;
use Maarheeze\Compass\Http\Requests\RepositoryNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

readonly class RepositoryController
{
    public function __construct(
        private IssueTypeOrder $issueTypeOrder,
        private ItemsPerPage $itemsPerPage,
        private MissingRepositoryResolver $missingRepositoryResolver,
        private Redirector $redirector,
        private RepositoryFiles $repositoryFiles,
        private RepositoryKindClassifier $repositoryKindClassifier,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    public function alerts(Repository $repository): View
    {
        return $this->view->make('compass::components.subject-alerts', [
            'alerts' => Alert::query()
                ->ofSubject($repository)
                ->subjectListed(),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_REPOSITORY_ALERTS->value, $repository),
        ]);
    }

    /**
     * @throws Throwable
     */
    public function delete(Repository $repository): RedirectResponse
    {
        $this->missingRepositoryResolver->delete($repository);

        return $this->redirector->route(RouteName::DASHBOARD);
    }

    public function file(Repository $repository, RepositoryFile $repositoryFile): View
    {
        if (!$this->repositoryFiles->collectedFiles($repository)->contains($repositoryFile)) {
            throw new NotFoundHttpException();
        }

        return match ($repositoryFile) {
            RepositoryFile::COMPOSER_JSON => $this->composerJsonView($repository, $repositoryFile),
            RepositoryFile::COMPOSER_LOCK => $this->composerLockView($repository, $repositoryFile),
            RepositoryFile::DEPENDABOT_YML => $this->dependabotYmlView($repository, $repositoryFile),
            RepositoryFile::PACKAGE_JSON => $this->packageJsonView($repository, $repositoryFile),
            RepositoryFile::PACKAGE_LOCK => $this->packageLockView($repository, $repositoryFile),
        };
    }

    public function files(Repository $repository): RedirectResponse|View
    {
        $firstCollectedFile = $this->repositoryFiles->collectedFiles($repository)->first();

        if ($firstCollectedFile === null) {
            return $this->view->make('compass::repositories.files.none', ['repository' => $repository]);
        }

        return $this->redirector->route(RouteName::REPOSITORY_FILE, [$repository, $firstCollectedFile]);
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
            'kindFilter' => $repositoryFilter->kindFilter(Repository::query(), $this->translator),
            'phpConstraintFilter' => $repositoryFilter->phpConstraintFilter(Repository::query(), $this->translator),
            'repositories' => $repositoryFilter
                ->repositories(Repository::query())
                ->listedPage($this->itemsPerPage),
            'visibilityFilter' => $repositoryFilter->visibilityFilter(Repository::query(), $this->translator),
        ]);
    }

    public function issues(Repository $repository): View
    {
        return $this->view->make('compass::repositories.issues', [
            'issues' => $repository->issues()->listed($this->issueTypeOrder),
            'repository' => $repository,
        ]);
    }

    public function pullRequests(Repository $repository): View
    {
        return $this->view->make('compass::repositories.pull-requests', [
            'pullRequests' => $repository->pullRequests()->listed(),
            'repository' => $repository,
        ]);
    }

    public function securityAlerts(Repository $repository): View
    {
        return $this->view->make('compass::repositories.security-alerts', [
            'securityAlerts' => $repository
                ->securityAlerts()
                ->open()
                ->listed(),
            'repository' => $repository,
        ]);
    }

    public function show(Repository $repository): View
    {
        return $this->view->make('compass::repositories.show', [
            'alertChecks' => AlertCheck::query()->ofSubject($repository)->listed(),
            'alerts' => Alert::query()
                ->ofSubject($repository)
                ->subjectListed(),
            'alertsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_REPOSITORY_ALERTS->value, $repository),
            'kind' => $this->repositoryKindClassifier->classify($repository),
            'recentAlertsUrl' => $this->urlGenerator->route(
                RouteName::ALERTS->value,
                AlertHistoryEntryFilter::repositoryRouteParameters($repository),
            ),
            'repository' => $repository,
        ]);
    }

    public function sites(Repository $repository): View
    {
        return $this->view->make('compass::repositories.sites', [
            'repository' => $repository,
            'sites' => $repository->sites()->listed(),
        ]);
    }

    public function tabs(Repository $repository, RepositoryNavigationTabsRequest $repositoryNavigationTabsRequest): View
    {
        return $this->view->make('compass::components.repository-tabs', [
            'activeRepositoryNavigationTab' => $repositoryNavigationTabsRequest->activeRepositoryNavigationTab(),
            'repository' => $repository,
        ]);
    }

    private function composerJsonView(Repository $repository, RepositoryFile $repositoryFile): View
    {
        return $this->view->make('compass::repositories.files.composer-json', [
            'developmentPackages' => ComposerJsonPackage::query()
                ->ofRepository($repository)
                ->development()
                ->listed(),
            'productionPackages' => ComposerJsonPackage::query()
                ->ofRepository($repository)
                ->production()
                ->listed(),
            'repository' => $repository,
            'repositoryFile' => $repositoryFile,
        ]);
    }

    private function composerLockView(Repository $repository, RepositoryFile $repositoryFile): View
    {
        return $this->view->make('compass::repositories.files.composer-lock', [
            'lockedPackages' => ComposerLockPackage::query()->ofRepository($repository)->listed(),
            'repository' => $repository,
            'repositoryFile' => $repositoryFile,
        ]);
    }

    private function dependabotYmlView(Repository $repository, RepositoryFile $repositoryFile): View
    {
        return $this->view->make('compass::repositories.files.dependabot-yml', [
            'repository' => $repository,
            'repositoryFile' => $repositoryFile,
        ]);
    }

    private function packageJsonView(Repository $repository, RepositoryFile $repositoryFile): View
    {
        return $this->view->make('compass::repositories.files.package-json', [
            'npmDevelopmentPackages' => PackageJsonPackage::query()
                ->ofRepository($repository)
                ->development()
                ->listed(),
            'npmProductionPackages' => PackageJsonPackage::query()
                ->ofRepository($repository)
                ->production()
                ->listed(),
            'repository' => $repository,
            'repositoryFile' => $repositoryFile,
        ]);
    }

    private function packageLockView(Repository $repository, RepositoryFile $repositoryFile): View
    {
        return $this->view->make('compass::repositories.files.package-lock', [
            'npmLockedPackages' => PackageLockPackage::query()->ofRepository($repository)->listed(),
            'repository' => $repository,
            'repositoryFile' => $repositoryFile,
        ]);
    }
}
