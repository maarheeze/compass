<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Queue\FailedJob;
use Maarheeze\Compass\View\Components\FailedJobRetryButton;

test('retry url retries the failed job', function (): void {
    $failedJob = new FailedJob(
        fake()->uuid(),
        fake()->word(),
        CarbonImmutable::parse(fake()->iso8601()),
        fake()->sentence(),
        fake()->sentence(),
    );

    $failedJobRetryButton = $this->application()->make(FailedJobRetryButton::class, ['failedJob' => $failedJob]);

    expect($failedJobRetryButton->retryUrl)
        ->toBe(route(RouteName::FAILED_JOB_RETRY, $failedJob->id));
});
