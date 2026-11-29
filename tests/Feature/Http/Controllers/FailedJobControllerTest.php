<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Maarheeze\Compass\Collections\FailedJobCollection;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('index lists the failed jobs of compass', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::FAILED_JOBS));

    $response->assertViewHas('failedJobs', static function (FailedJobCollection $viewFailedJobs) use ($failedJobId): bool {
        return $viewFailedJobs->sole()->id === $failedJobId;
    });
});

test('retry puts the failed job back onto its queue', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $queueFake = new QueueFake($this->app);
    $this->app->instance('queue', $queueFake);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    expect($queueFake->pushedRaw())
        ->toHaveCount(1);
});

test('retry redirects to the failed jobs', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $this->app->instance('queue', new QueueFake($this->app));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertRedirect(route(RouteName::FAILED_JOBS));
});

test('retry answers a request for json with accepted', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $this->app->instance('queue', new QueueFake($this->app));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertStatus(Response::HTTP_ACCEPTED);
});

test('retry does not find a failed job of the host', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $this->app->instance('queue', new QueueFake($this->app));
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::FAILED_JOB_RETRY, $failedJobId));

    $response->assertNotFound();
});

test('delete removes the failed job from the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    expect($fileFailedJobProvider->find($failedJobId))
        ->toBeNull();
});

test('delete redirects to the failed jobs', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    $response->assertRedirect(route(RouteName::FAILED_JOBS));
});

test('delete answers a request for json with accepted', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->deleteJson(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    $response->assertStatus(Response::HTTP_ACCEPTED);
});

test('delete leaves a failed job of the host in the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->app->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))]),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::FAILED_JOB_DELETE, $failedJobId));

    expect($fileFailedJobProvider->find($failedJobId))
        ->not->toBeNull();
});
