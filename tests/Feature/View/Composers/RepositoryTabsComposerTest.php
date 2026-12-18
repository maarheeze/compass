<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\RepositoryNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Composers\RepositoryTabsComposer;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\RepositoryNavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the tab of the active repository navigation tab as the only active one', function (): void {
    $repository = Repository::factory()->create();

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => RepositoryNavigationTab::FILES]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    $tabs = Assert::isInstanceOf($repositoryTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::REPOSITORY_FILES, $repository));
});

test('tabs count the rows of the repository on their page', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $alertCount = fake()->numberBetween(1, 3);
    Alert::factory()
        ->count($alertCount)
        ->active()
        ->composerNotAsRequired()
        ->for($repository, 'subject')
        ->create();
    $issueCount = fake()->numberBetween(1, 3);
    Issue::factory()
        ->count($issueCount)
        ->create(['repository_id' => $repository->id]);
    $pullRequestCount = fake()->numberBetween(1, 3);
    PullRequest::factory()
        ->count($pullRequestCount)
        ->create(['repository_id' => $repository->id]);
    $securityAlertCount = fake()->numberBetween(1, 3);
    SecurityAlert::factory()
        ->count($securityAlertCount)
        ->create(['repository_id' => $repository->id]);
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['repository_url' => $repository->source_url]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => null]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    $tabs = Assert::isInstanceOf($repositoryTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->pluck('count')->all())
        ->toBe([$alertCount, $issueCount, $pullRequestCount, $securityAlertCount, $siteCount, 1]);
});

test('overview tab leaves out the alerts of the repository that are marked done', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerNotAsRequired()
        ->done()
        ->for($repository, 'subject')
        ->create();

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => null]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    $tabs = Assert::isInstanceOf($repositoryTabsView->getData()['tabs'], NavigationTabCollection::class);
    $overviewTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::REPOSITORY, $repository)), NavigationTab::class);
    expect($overviewTab->count)
        ->toBe(0);
});

test('security alerts tab leaves out the closed security alerts of the repository', function (): void {
    $repository = Repository::factory()->create();
    SecurityAlert::factory()->create([
        'repository_id' => $repository->id,
        'closed_at' => fake()->dateTime(),
    ]);

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => null]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    $tabs = Assert::isInstanceOf($repositoryTabsView->getData()['tabs'], NavigationTabCollection::class);
    $securityAlertsTab = Assert::isInstanceOf(
        $tabs->firstWhere('url', route(RouteName::REPOSITORY_SECURITY_ALERTS, $repository)),
        NavigationTab::class,
    );
    expect($securityAlertsTab->count)
        ->toBe(0);
});

test('overview tab leaves out the alerts of the security alerts of the repository', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->active()
        ->securityAlertCritical()
        ->for(SecurityAlert::factory()->for($repository), 'subject')
        ->create();

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => null]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    $tabs = Assert::isInstanceOf($repositoryTabsView->getData()['tabs'], NavigationTabCollection::class);
    $overviewTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::REPOSITORY, $repository)), NavigationTab::class);
    expect($overviewTab->count)
        ->toBe(0);
});

test('live url carries the active repository navigation tab', function (): void {
    $repository = Repository::factory()->create();

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => RepositoryNavigationTab::FILES]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    expect($repositoryTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_REPOSITORY_TABS, [$repository, RepositoryNavigationTabsRequest::ACTIVE_PARAMETER => RepositoryNavigationTab::FILES->value]));
});

test('live url carries no active tab without an active repository navigation tab', function (): void {
    $repository = Repository::factory()->create();

    $repositoryTabsComposer = $this->application()->make(RepositoryTabsComposer::class);
    $repositoryTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.repository-tabs', ['repository' => $repository, 'activeRepositoryNavigationTab' => null]);
    $repositoryTabsComposer->compose($repositoryTabsView);

    expect($repositoryTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_REPOSITORY_TABS, $repository));
});
