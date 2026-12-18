<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Webmozart\Assert\Assert;

readonly class NavigationAlertButtonComposer
{
    public function __construct(
        private AlertTypes $alertTypes,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $alertsNotDone = Assert::isInstanceOf(Alert::query()->notDone()->get(), AlertCollection::class);

        $view->with([
            'alertLevelCounts' => $alertsNotDone
                ->unmutedOpen()
                ->levelCounts($this->alertTypes),
            'dashboardUrl' => $this->urlGenerator->route(RouteName::DASHBOARD->value),
            'hasAlerts' => $alertsNotDone->isNotEmpty(),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_NAVIGATION_ALERT_BUTTON->value),
        ]);
    }
}
