<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Collections\ScheduledCommandCollection;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Http\RunTypeFilter;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\RunFailure;
use Maarheeze\Compass\Models\RunResult;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('index lists the latest run first', function (): void {
    $earlierRun = Run::factory()->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $laterRun = Run::factory()->create(['created_at' => fake()->dateTimeBetween('-1 month')]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas(
        'runs',
        static function (LengthAwarePaginator $viewRuns) use ($earlierRun, $laterRun): bool {
            return Assert::isInstanceOf($viewRuns->first(), Run::class)->id->equals($laterRun->id)
                && Assert::isInstanceOf($viewRuns->last(), Run::class)->id->equals($earlierRun->id);
        },
    );
});

test('index loads the failures of the runs', function (): void {
    RunFailure::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns): bool {
        return Assert::isInstanceOf($viewRuns->sole(), Run::class)->relationLoaded('failures');
    });
});

test('index loads the results of the runs', function (): void {
    RunResult::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns): bool {
        return Assert::isInstanceOf($viewRuns->sole(), Run::class)->relationLoaded('results');
    });
});

test('index shows the configured number of runs per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns) use ($itemsPerPage): bool {
        return $viewRuns->perPage() === $itemsPerPage;
    });
});

test('index on a collector type contains only the runs of that collector', function (): void {
    $sitesRun = Run::factory()->create(['collector' => CollectorType::SITES]);
    Run::factory()->create(['collector' => CollectorType::REPOSITORIES]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns) use ($sitesRun): bool {
        return Assert::isInstanceOf($viewRuns->sole(), Run::class)->is($sitesRun);
    });
});

test('index on a task type contains only the runs of that task', function (): void {
    $siteEndpointsRun = Run::factory()->create([
        'source' => null,
        'collector' => null,
        'task' => TaskType::SITE_ENDPOINTS,
    ]);
    Run::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, RunTypeFilter::taskTypeRouteParameters(TaskType::SITE_ENDPOINTS)));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns) use ($siteEndpointsRun): bool {
        return Assert::isInstanceOf($viewRuns->sole(), Run::class)->is($siteEndpointsRun);
    });
});

test('index on a collector type contains a run types filter counting all runs', function (): void {
    Run::factory()->create(['collector' => CollectorType::REPOSITORIES]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('runTypesFilter', static function (Filter $viewRunTypesFilter): bool {
        $repositoriesQueryParameters = RunTypeFilter::collectorTypeRouteParameters(CollectorType::REPOSITORIES);
        $repositoriesOption = $viewRunTypesFilter->options->firstOrFail(
            static function (FilterOption $filterOption) use ($repositoriesQueryParameters): bool {
                return $filterOption->queryParameters === $repositoriesQueryParameters;
            },
        );

        return $repositoriesOption->count === 1;
    });
});

test('index refuses an unknown collector type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, [RunTypeFilter::COLLECTOR_PARAMETER => fake()->word()]));

    $response->assertInvalid(RunTypeFilter::COLLECTOR_PARAMETER);
});

test('index refuses an unknown task type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, [RunTypeFilter::TASK_PARAMETER => fake()->word()]));

    $response->assertInvalid(RunTypeFilter::TASK_PARAMETER);
});

test('index lists the scheduled commands', function (): void {
    $command = sprintf('compass:%s', fake()->slug());
    $schedule = new Schedule();
    $schedule->command($command);
    $this->application()->instance(Schedule::class, $schedule);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas(
        'scheduledCommands',
        static function (ScheduledCommandCollection $viewScheduledCommands) use ($command): bool {
            return $viewScheduledCommands->sole()->command === $command;
        },
    );
});

test('index links the failed jobs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS));

    $response->assertViewHas('failedJobsUrl', route(RouteName::FAILED_JOBS));
});

test('run runs the scheduled command of the mutex name', function (): void {
    $isRun = false;
    $kernel = Assert::isInstanceOf($this->application()->make(Kernel::class), ConsoleKernel::class);
    $kernel->registerCommand(new ClosureCommand('compass:fake-command {--priority=}', function () use (&$isRun): void {
        $isRun = true;
    }));
    $schedule = new Schedule();
    $event = $schedule->command('compass:fake-command');
    $this->application()->instance(Schedule::class, $schedule);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::RUNS_RUN), ['mutex_name' => $event->mutexName()]);

    expect($isRun)
        ->toBeTrue();
});

test('run sends the user back to the runs page', function (): void {
    $kernel = Assert::isInstanceOf($this->application()->make(Kernel::class), ConsoleKernel::class);
    $kernel->registerCommand(new ClosureCommand('compass:fake-command {--priority=}', function (): void {
    }));
    $schedule = new Schedule();
    $event = $schedule->command('compass:fake-command');
    $this->application()->instance(Schedule::class, $schedule);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::RUNS_RUN), ['mutex_name' => $event->mutexName()]);

    $response->assertRedirect(route(RouteName::RUNS));
});

test('run answers a request for json with an empty accepted', function (): void {
    $kernel = Assert::isInstanceOf($this->application()->make(Kernel::class), ConsoleKernel::class);
    $kernel->registerCommand(new ClosureCommand('compass:fake-command {--priority=}', function (): void {
    }));
    $schedule = new Schedule();
    $event = $schedule->command('compass:fake-command');
    $this->application()->instance(Schedule::class, $schedule);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::RUNS_RUN), ['mutex_name' => $event->mutexName()]);

    $response->assertNoContent(Response::HTTP_ACCEPTED);
});

test('run refuses a mutex name of no scheduled command', function (): void {
    $this->application()->instance(Schedule::class, new Schedule());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::RUNS_RUN), ['mutex_name' => fake()->sha1()]);

    $response->assertSessionHasErrors('mutex_name');
});

test('index on a collector type keeps the collector type on the other pages', function (): void {
    $collectorType = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, RunTypeFilter::collectorTypeRouteParameters($collectorType)));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns) use ($collectorType): bool {
        return $viewRuns->url(2) === route(RouteName::RUNS, [
            ...RunTypeFilter::collectorTypeRouteParameters($collectorType),
            'page' => 2,
        ]);
    });
});

test('index links the run history to its live url with the filter', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('runHistoryLiveUrl', route(RouteName::LIVE_RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));
});

test('history renders the run history', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS));

    $response->assertViewIs('compass::components.run-history');
});

test('history on a collector type contains only the runs of that collector', function (): void {
    $sitesRun = Run::factory()->create(['collector' => CollectorType::SITES]);
    Run::factory()->create(['collector' => CollectorType::REPOSITORIES]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns) use ($sitesRun): bool {
        return Assert::isInstanceOf($viewRuns->sole(), Run::class)->is($sitesRun);
    });
});

test('history links its other pages to the runs page with the filter', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('runs', static function (LengthAwarePaginator $viewRuns): bool {
        return $viewRuns->url(2) === route(RouteName::RUNS, [
            ...RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES),
            'page' => 2,
        ]);
    });
});

test('history links the run history to its live url with the filter', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_RUNS, RunTypeFilter::collectorTypeRouteParameters(CollectorType::SITES)));
});

test('history links the runs to the failed jobs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS));

    $response->assertViewHas('failedJobsUrl', route(RouteName::FAILED_JOBS));
});

test('history refuses an unknown collector type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RUNS, [RunTypeFilter::COLLECTOR_PARAMETER => fake()->word()]));

    $response->assertInvalid(RunTypeFilter::COLLECTOR_PARAMETER);
});
