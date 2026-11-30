<?php

declare(strict_types=1);

use Illuminate\Queue\Failed\FileFailedJobProvider;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Http\FailedJobRouteParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Webmozart\Assert\Assert;

test('failed job returns the failed job of compass with the id', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobRouteParameter = $this->application()->make(FailedJobRouteParameter::class);

    expect($failedJobRouteParameter->failedJob($failedJobId)->id)
        ->toBe($failedJobId);
});

test('failed job is not found for a failed job of the host', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobRouteParameter = $this->application()->make(FailedJobRouteParameter::class);
    $failedJobRouteParameter->failedJob($failedJobId);
})->throws(NotFoundHttpException::class);
