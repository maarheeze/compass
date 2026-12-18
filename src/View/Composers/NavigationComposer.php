<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Authentication\AuthenticatedUser;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Http\RouteName;

readonly class NavigationComposer
{
    public function __construct(
        private AuthenticatedUser $authenticatedUser,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $view->with([
            'channelName' => CompassChannel::NAME,
            'dashboardUrl' => $this->urlGenerator->route(RouteName::DASHBOARD->value),
            'logoutUrl' => $this->urlGenerator->route(RouteName::LOGOUT->value),
            'settingsUrl' => $this->urlGenerator->route(RouteName::SETTINGS_EDIT->value),
            'user' => $this->authenticatedUser->user(),
        ]);
    }
}
