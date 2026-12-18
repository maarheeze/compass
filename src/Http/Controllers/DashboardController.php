<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;

readonly class DashboardController
{
    public function __construct(
        private AlertTypes $alertTypes,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    public function alerts(): View
    {
        return $this->view->make('compass::components.dashboard-alerts', [
            'alerts' => Alert::query()->dashboardListed($this->alertTypes),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_DASHBOARD_ALERTS->value),
        ]);
    }

    public function show(): View
    {
        return $this->view->make('compass::dashboard', [
            'alerts' => Alert::query()->dashboardListed($this->alertTypes),
            'alertsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_DASHBOARD_ALERTS->value),
            'recentAlertsUrl' => $this->urlGenerator->route(RouteName::ALERTS->value),
        ]);
    }
}
