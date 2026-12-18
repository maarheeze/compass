<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Config\Repository as Config;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Webmozart\Assert\Assert;

use function array_values;

readonly class DashboardController
{
    public function __construct(
        private AlertTypes $alertTypes,
        private Config $config,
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
        $dashboardPackageNames = $this->dashboardPackageNames();

        return $this->view->make('compass::dashboard', [
            'alerts' => Alert::query()->dashboardListed($this->alertTypes),
            'alertsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_DASHBOARD_ALERTS->value),
            'dashboardPackageNames' => $dashboardPackageNames,
            'packageVersionCounts' => ComposerLockPackage::query()->versionCounts(...$dashboardPackageNames),
            'recentAlertsUrl' => $this->urlGenerator->route(RouteName::ALERTS->value),
        ]);
    }

    /**
     * @return list<string>
     */
    private function dashboardPackageNames(): array
    {
        $dashboardPackageNames = $this->config->array('compass.dashboard_packages');
        Assert::allString($dashboardPackageNames);

        return array_values($dashboardPackageNames);
    }
}
