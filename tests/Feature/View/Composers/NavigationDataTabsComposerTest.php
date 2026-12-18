<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\DataNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Composers\NavigationDataTabsComposer;
use Maarheeze\Compass\View\DataNavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the tab of the active data navigation tab as the only active one', function (): void {
    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => DataNavigationTab::SITES]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    $tabs = Assert::isInstanceOf($navigationDataTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SITES));
});

test('tabs have no active tab without an active data navigation tab', function (): void {
    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => null]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    $tabs = Assert::isInstanceOf($navigationDataTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true))
        ->toBeEmpty();
});

test('tabs label each tab with its translated label', function (): void {
    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => null]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    $tabs = Assert::isInstanceOf($navigationDataTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->pluck('label')->all())
        ->toBe(['Dashboard', 'Repositories', 'Issues', 'Pull requests', 'Sites', 'Servers']);
});

test('tabs count the rows of their page', function (): void {
    $repositoryCount = fake()->numberBetween(1, 3);
    Repository::factory()
        ->count($repositoryCount)
        ->create();
    $issueCount = fake()->numberBetween(1, 3);
    Issue::factory()
        ->count($issueCount)
        ->create(['repository_id' => null]);
    $pullRequestCount = fake()->numberBetween(1, 3);
    PullRequest::factory()
        ->count($pullRequestCount)
        ->create(['repository_id' => null]);
    $server = Server::factory()->create();
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['server_id' => $server->id]);

    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => null]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    $tabs = Assert::isInstanceOf($navigationDataTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->pluck('count')->all())
        ->toBe([null, $repositoryCount, $issueCount, $pullRequestCount, $siteCount, 1]);
});

test('live url carries the active data navigation tab', function (): void {
    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => DataNavigationTab::SITES]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    expect($navigationDataTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_NAVIGATION_DATA_TABS, [DataNavigationTabsRequest::ACTIVE_PARAMETER => DataNavigationTab::SITES->value]));
});

test('live url carries no active tab without an active data navigation tab', function (): void {
    $navigationDataTabsComposer = $this->application()->make(NavigationDataTabsComposer::class);
    $navigationDataTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-data-tabs', ['activeDataNavigationTab' => null]);
    $navigationDataTabsComposer->compose($navigationDataTabsView);

    expect($navigationDataTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_NAVIGATION_DATA_TABS));
});
