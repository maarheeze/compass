<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Maarheeze\Compass\Collector\SiteReports\SiteReportsCollector;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Collector\SourceDrivers;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class ClientSourceRouteParameter
{
    public function __construct(
        private SourceConfigs $sourceConfigs,
        private SourceDrivers $sourceDrivers,
    ) {
    }

    public function source(string $routeParameter): string
    {
        foreach ($this->sourceConfigs->all() as $sourceConfig) {
            if (
                $sourceConfig->key === $routeParameter
                && $this->sourceDrivers->hasCollector($sourceConfig->key, SiteReportsCollector::class)
            ) {
                return $routeParameter;
            }
        }

        throw new NotFoundHttpException();
    }
}
