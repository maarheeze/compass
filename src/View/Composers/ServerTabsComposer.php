<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

readonly class ServerTabsComposer
{
    public function __construct(
        private Request $request,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $server = Assert::isInstanceOf($view->getData()['server'], Server::class);

        $view->with('tabs', new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SERVER->value, $server),
                Assert::string($this->translator->get('compass::server.overview')),
                'compass::icons.home',
                $this->request->routeIs(RouteName::SERVER->value),
                $server->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SERVER_SITES->value, $server),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $this->request->routeIs(RouteName::SERVER_SITES->value),
                $server->sites()->count(),
            ),
        ]));
    }
}
