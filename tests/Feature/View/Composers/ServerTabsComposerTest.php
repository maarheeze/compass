<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\ServerNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Composers\ServerTabsComposer;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\ServerNavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the tab of the active server navigation tab as the only active one', function (): void {
    $server = Server::factory()->create();

    $serverTabsComposer = $this->application()->make(ServerTabsComposer::class);
    $serverTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.server-tabs', ['server' => $server, 'activeServerNavigationTab' => ServerNavigationTab::SITES]);
    $serverTabsComposer->compose($serverTabsView);

    $tabs = Assert::isInstanceOf($serverTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SERVER_SITES, $server));
});

test('tabs count the rows of the server on their page', function (): void {
    $server = Server::factory()->create();
    $alertCount = fake()->numberBetween(1, 3);
    Alert::factory()
        ->count($alertCount)
        ->active()
        ->for($server, 'subject')
        ->create();
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['server_id' => $server->id]);

    $serverTabsComposer = $this->application()->make(ServerTabsComposer::class);
    $serverTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.server-tabs', ['server' => $server, 'activeServerNavigationTab' => null]);
    $serverTabsComposer->compose($serverTabsView);

    $tabs = Assert::isInstanceOf($serverTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->pluck('count')->all())
        ->toBe([$alertCount, $siteCount]);
});

test('overview tab leaves out the alerts of the server that are marked done', function (): void {
    $server = Server::factory()->create();
    Alert::factory()
        ->done()
        ->for($server, 'subject')
        ->create();

    $serverTabsComposer = $this->application()->make(ServerTabsComposer::class);
    $serverTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.server-tabs', ['server' => $server, 'activeServerNavigationTab' => null]);
    $serverTabsComposer->compose($serverTabsView);

    $tabs = Assert::isInstanceOf($serverTabsView->getData()['tabs'], NavigationTabCollection::class);
    $overviewTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::SERVER, $server)), NavigationTab::class);
    expect($overviewTab->count)
        ->toBe(0);
});

test('live url carries the active server navigation tab', function (): void {
    $server = Server::factory()->create();

    $serverTabsComposer = $this->application()->make(ServerTabsComposer::class);
    $serverTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.server-tabs', ['server' => $server, 'activeServerNavigationTab' => ServerNavigationTab::SITES]);
    $serverTabsComposer->compose($serverTabsView);

    expect($serverTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_SERVER_TABS, [$server, ServerNavigationTabsRequest::ACTIVE_PARAMETER => ServerNavigationTab::SITES->value]));
});

test('live url carries no active tab without an active server navigation tab', function (): void {
    $server = Server::factory()->create();

    $serverTabsComposer = $this->application()->make(ServerTabsComposer::class);
    $serverTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.server-tabs', ['server' => $server, 'activeServerNavigationTab' => null]);
    $serverTabsComposer->compose($serverTabsView);

    expect($serverTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_SERVER_TABS, $server));
});
