<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\Sites\MissingSiteResolver;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\Requests\SiteFilterRequest;
use Maarheeze\Compass\Http\Requests\SiteNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Throwable;

readonly class SiteController
{
    public function __construct(
        private ItemsPerPage $itemsPerPage,
        private MissingSiteResolver $missingSiteResolver,
        private Redirector $redirector,
        private ResponseFactory $responseFactory,
        private RunRecorder $runRecorder,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    public function alerts(Site $site): View
    {
        return $this->view->make('compass::components.subject-alerts', [
            'alerts' => Alert::query()
                ->ofSubject($site)
                ->subjectListed(),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_SITE_ALERTS->value, $site),
        ]);
    }

    /**
     * @throws Throwable
     */
    public function delete(Site $site): RedirectResponse
    {
        $this->missingSiteResolver->delete($site);

        return $this->redirector->route(RouteName::DASHBOARD);
    }

    public function endpoints(Site $site): View
    {
        return $this->view->make('compass::sites.endpoints', [
            'inactiveSiteEndpointChecks' => $site->endpointChecks()->listed(),
            'reportedSiteEndpoints' => SiteEndpoint::query()->ofSite($site)->listed(),
            'site' => $site,
        ]);
    }

    public function ignore(Site $site): RedirectResponse
    {
        $this->missingSiteResolver->ignore($site);

        return $this->redirector->route(RouteName::DASHBOARD);
    }

    public function index(SiteFilterRequest $siteFilterRequest): View
    {
        $siteFilter = $siteFilterRequest->siteFilter();

        return $this->view->make('compass::sites.index', [
            'phpVersionFilter' => $siteFilter->phpVersionFilter(Site::query(), $this->translator),
            'serverFilter' => $siteFilter->serverFilter(Site::query(), Server::query(), $this->translator),
            'sites' => $siteFilter
                ->sites(Site::query())
                ->listedPage($this->itemsPerPage),
        ]);
    }

    public function inspect(Site $site, Request $request): RedirectResponse|Response
    {
        $this->runRecorder->startSiteInspection($site);

        if ($request->expectsJson()) {
            return $this->responseFactory->noContent(Response::HTTP_ACCEPTED);
        }

        return $this->redirector->route(RouteName::SITE, $site);
    }

    public function reports(Site $site): View
    {
        $site->load('report');

        return $this->view->make('compass::components.site-reports', [
            'clientCheck' => $site->clientCheck(),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_SITE_REPORTS->value, $site),
            'site' => $site,
        ]);
    }

    public function scheduledTasks(Site $site): View
    {
        return $this->view->make('compass::sites.scheduled-tasks', [
            'site' => $site,
        ]);
    }

    public function show(Site $site): View
    {
        $site->load(['domains', 'latestDeployment', 'report', 'repository', 'server']);

        return $this->view->make('compass::sites.show', [
            'alertChecks' => AlertCheck::query()->ofSubject($site)->listed(),
            'alerts' => Alert::query()
                ->ofSubject($site)
                ->subjectListed(),
            'alertsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_SITE_ALERTS->value, $site),
            'clientCheck' => $site->clientCheck(),
            'recentAlertsUrl' => $this->urlGenerator->route(
                RouteName::ALERTS->value,
                AlertHistoryEntryFilter::siteRouteParameters($site),
            ),
            'reportsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_SITE_REPORTS->value, $site),
            'site' => $site,
        ]);
    }

    public function tabs(Site $site, SiteNavigationTabsRequest $siteNavigationTabsRequest): View
    {
        return $this->view->make('compass::components.site-tabs', [
            'activeSiteNavigationTab' => $siteNavigationTabsRequest->activeSiteNavigationTab(),
            'site' => $site,
        ]);
    }
}
