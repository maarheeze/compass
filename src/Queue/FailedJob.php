<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Queue;

use Carbon\CarbonImmutable;

readonly class FailedJob
{
    public function __construct(
        public string $id,
        public string $className,
        public CarbonImmutable $failedAt,
        public string $error,
        public string $stackTrace,
    ) {
    }
}
