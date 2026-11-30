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

    public function show(): View
    {
        return $this->view->make('compass::dashboard', [
            'alerts' => Alert::query()
                ->notDone()
                ->listed()
                ->sortedByLevel($this->alertTypes),
            'recentAlertsUrl' => $this->urlGenerator->route(RouteName::ALERTS->value),
        ]);
    }
}
