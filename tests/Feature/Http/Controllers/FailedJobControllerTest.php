<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\Queue\FailedJob;
use Webmozart\Assert\Assert;

test('index lists the failed jobs of compass', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($failedJobId): bool {
        return Assert::isInstanceOf($viewFailedJobs->sole(), FailedJob::class)->id === $failedJobId;
    });
});

test('index shows the configured number of failed jobs per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($itemsPerPage): bool {
        return $viewFailedJobs->perPage() === $itemsPerPage;
    });
});

test('index shows the failed jobs past the first page on the next page', function (): void {
    $this->setConfiguration('compass.items_per_page', 1);
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $firstFailedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS, ['page' => 2]));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($firstFailedJobId): bool {
        return Assert::isInstanceOf($viewFailedJobs->sole(), FailedJob::class)->id === $firstFailedJobId;
    });
});

test('retry puts the failed job back onto its queue', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $queueFake = new QueueFake($this->application());
    $this->application()->instance('queue', $queueFake);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    expect($queueFake->pushedRaw())
        ->toHaveCount(1);
});

test('retry redirects to the failed jobs', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $this->application()->instance('queue', new QueueFake($this->application()));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertRedirect(route(RouteName::FAILED_JOBS));
});

test('retry answers a request for json with accepted', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $this->application()->instance('queue', new QueueFake($this->application()));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertStatus(Response::HTTP_ACCEPTED);
});

test('retry does not find a failed job of the host', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $this->application()->instance('queue', new QueueFake($this->application()));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertNotFound();
});

test('delete removes the failed job from the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    expect($fileFailedJobProvider->find($failedJobId))
        ->toBeNull();
});

test('delete redirects to the failed jobs', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    $response->assertRedirect(route(RouteName::FAILED_JOBS));
});

test('delete answers a request for json with accepted', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->deleteJson(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    $response->assertStatus(Response::HTTP_ACCEPTED);
});

test('delete leaves a failed job of the host in the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    expect($fileFailedJobProvider->find($failedJobId))
        ->not->toBeNull();
});

test('index keeps the query on the other pages', function (): void {
    $query = [fake()->word() => fake()->word()];
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS, $query));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($query): bool {
        return $viewFailedJobs->url(2) === route(RouteName::FAILED_JOBS, [...$query, 'page' => 2]);
    });
});

test('index links the failed job list to its live url with the query', function (): void {
    $query = [fake()->word() => fake()->word()];
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS, $query));

    $response->assertViewHas('failedJobListLiveUrl', route(RouteName::LIVE_FAILED_JOBS, $query));
});

test('failed jobs renders the failed job list', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_FAILED_JOBS));

    $response->assertViewIs('compass::components.failed-job-list');
});

test('failed jobs lists the failed jobs of compass', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_FAILED_JOBS));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($failedJobId): bool {
        return Assert::isInstanceOf($viewFailedJobs->sole(), FailedJob::class)->id === $failedJobId;
    });
});

test('failed jobs links its other pages to the failed jobs page with the query', function (): void {
    $query = [fake()->word() => fake()->word()];
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_FAILED_JOBS, $query));

    $response->assertViewHas('failedJobs', static function (LengthAwarePaginator $viewFailedJobs) use ($query): bool {
        return $viewFailedJobs->url(2) === route(RouteName::FAILED_JOBS, [...$query, 'page' => 2]);
    });
});

test('failed jobs links the failed job list to its live url with the query', function (): void {
    $query = [fake()->word() => fake()->word()];
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_FAILED_JOBS, $query));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_FAILED_JOBS, $query));
});
