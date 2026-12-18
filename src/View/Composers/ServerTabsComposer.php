<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\ServerNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\ServerNavigationTab;
use Webmozart\Assert\Assert;

readonly class ServerTabsComposer
{
    public function __construct(
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $server = Assert::isInstanceOf($view->getData()['server'], Server::class);
        $activeServerNavigationTab = Assert::nullOrIsInstanceOf($view->getData()['activeServerNavigationTab'], ServerNavigationTab::class);

        $view->with([
            'liveUrl' => $this->liveUrl($server, $activeServerNavigationTab),
            'tabs' => $this->tabs($server, $activeServerNavigationTab),
        ]);
    }

    private function liveUrl(Server $server, ?ServerNavigationTab $activeServerNavigationTab): string
    {
        if ($activeServerNavigationTab === null) {
            return $this->urlGenerator->route(RouteName::LIVE_SERVER_TABS->value, $server);
        }

        return $this->urlGenerator->route(RouteName::LIVE_SERVER_TABS->value, [
            $server,
            ServerNavigationTabsRequest::ACTIVE_PARAMETER => $activeServerNavigationTab->value,
        ]);
    }

    private function tabs(Server $server, ?ServerNavigationTab $activeServerNavigationTab): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SERVER->value, $server),
                Assert::string($this->translator->get('compass::server.overview')),
                'compass::icons.home',
                $activeServerNavigationTab === ServerNavigationTab::OVERVIEW,
                $server->alerts()
                    ->notDone()
                    ->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SERVER_SITES->value, $server),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $activeServerNavigationTab === ServerNavigationTab::SITES,
                $server->sites()->count(),
            ),
        ]);
    }
}
