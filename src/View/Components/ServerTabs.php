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
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

class ServerTabs extends Component
{
    public readonly NavigationTabCollection $tabs;

    public function __construct(
        Server $server,
        Request $request,
        Translator $translator,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->tabs = new NavigationTabCollection([
            new NavigationTab(
                $urlGenerator->route(RouteName::SERVER->value, $server),
                Assert::string($translator->get('compass::server.overview')),
                'compass::icons.home',
                $request->routeIs(RouteName::SERVER->value),
                $server->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::SERVER_SITES->value, $server),
                Assert::string($translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $request->routeIs(RouteName::SERVER_SITES->value),
                $server->sites()->count(),
            ),
        ]);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.page-tabs');
    }
}
