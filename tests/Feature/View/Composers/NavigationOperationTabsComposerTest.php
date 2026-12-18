<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Http\Requests\OperationNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\Composers\NavigationOperationTabsComposer;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\OperationNavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the tab of the active operation navigation tab as the only active one', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => OperationNavigationTab::RUNS]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::RUNS));
});

test('tabs have no active tab without an active operation navigation tab', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true))
        ->toBeEmpty();
});

test('tabs label each tab with its translated label', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->pluck('label')->all())
        ->toBe(['Failed jobs', 'Runs']);
});

test('runs tab has no count', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    $runsTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::RUNS)), NavigationTab::class);
    expect($runsTab->count)
        ->toBeNull();
});

test('failed jobs tab counts the failed jobs of compass kept in the database', function (): void {
    $this->loadLaravelMigrations();
    $databaseUuidFailedJobProvider = new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    );
    $this->application()->instance('queue.failer', $databaseUuidFailedJobProvider);
    $failedJobCount = fake()->numberBetween(1, 5);

    for ($failedJobNumber = 0; $failedJobNumber < $failedJobCount; $failedJobNumber++) {
        $databaseUuidFailedJobProvider->log(
            fake()->word(),
            fake()->word(),
            json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
            new RuntimeException(fake()->sentence()),
        );
    }

    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBe($failedJobCount);
});

test('failed jobs tab has no count for failed jobs kept in a file', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );

    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBeNull();
});

test('failed jobs tab has no count without failed jobs of compass', function (): void {
    $this->loadLaravelMigrations();
    $this->application()->instance('queue.failer', new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    ));

    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    $tabs = Assert::isInstanceOf($navigationOperationTabsView->getData()['tabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBeNull();
});

test('live url carries the active operation navigation tab', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => OperationNavigationTab::RUNS]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    expect($navigationOperationTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS, [OperationNavigationTabsRequest::ACTIVE_PARAMETER => OperationNavigationTab::RUNS->value]));
});

test('live url carries no active tab without an active operation navigation tab', function (): void {
    $navigationOperationTabsComposer = $this->application()->make(NavigationOperationTabsComposer::class);
    $navigationOperationTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-operation-tabs', ['activeOperationNavigationTab' => null]);
    $navigationOperationTabsComposer->compose($navigationOperationTabsView);

    expect($navigationOperationTabsView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS));
});
