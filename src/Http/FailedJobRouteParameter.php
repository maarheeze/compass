<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Maarheeze\Compass\Queue\FailedJob;
use Maarheeze\Compass\Queue\FailedJobs;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class FailedJobRouteParameter
{
    public function __construct(
        private FailedJobs $failedJobs,
    ) {
    }

    public function failedJob(string $routeParameter): FailedJob
    {
        $failedJob = $this->failedJobs->find($routeParameter);

        if (!$failedJob instanceof FailedJob) {
            throw new NotFoundHttpException();
        }

        return $failedJob;
    }
}
