<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\Server;

readonly class ServerController
{
    public function __construct(
        private ItemsPerPage $itemsPerPage,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    public function index(): View
    {
        return $this->view->make('compass::servers.index', [
            'servers' => Server::query()->listedPage($this->itemsPerPage),
        ]);
    }

    public function show(Server $server): View
    {
        $serverMonitors = $server->monitors()->listed();

        return $this->view->make('compass::servers.show', [
            'alertChecks' => AlertCheck::query()->ofSubject($server)->listed(),
            'alerts' => Alert::query()
                ->ofSubject($server)
                ->notDone()
                ->listed(),
            'missingRequiredServerMonitors' => $server
                ->requiredMonitors()
                ->listed()
                ->requiredServerMonitorsMissingFrom($serverMonitors),
            'recentAlertsUrl' => $this->urlGenerator->route(
                RouteName::ALERTS->value,
                AlertHistoryEntryFilter::serverRouteParameters($server),
            ),
            'server' => $server,
            'serverMonitors' => $serverMonitors,
        ]);
    }

    public function sites(Server $server): View
    {
        return $this->view->make('compass::servers.sites', [
            'server' => $server,
            'sites' => $server->sites()->listed(),
        ]);
    }
}
