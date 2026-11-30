<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Queue\FailedJob;
use Maarheeze\Compass\View\Components\FailedJobDeleteButton;

test('delete url deletes the failed job', function (): void {
    $failedJob = new FailedJob(
        fake()->uuid(),
        fake()->word(),
        CarbonImmutable::parse(fake()->iso8601()),
        fake()->sentence(),
        fake()->sentence(),
    );

    $failedJobDeleteButton = $this->application()->make(FailedJobDeleteButton::class, ['failedJob' => $failedJob]);

    expect($failedJobDeleteButton->deleteUrl)
        ->toBe(route(RouteName::FAILED_JOB_DELETE, $failedJob->id));
});
