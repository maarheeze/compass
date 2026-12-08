<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

readonly class CollectedSiteReport
{
    /**
     * @param list<CollectedSiteEndpoint>|null $endpoints
     */
    private function __construct(
        public SiteReportStatus $status,
        public ?bool $appDebug,
        public ?string $appEnv,
        public ?string $appName,
        public ?array $endpoints,
        public ?CollectedLastLoggedAt $lastLoggedAt,
        public ?bool $maintenanceMode,
        public ?string $queueDriver,
        public ?CollectedScheduler $scheduler,
    ) {
    }

    public static function incorrect(): self
    {
        return new self(SiteReportStatus::INCORRECT, null, null, null, [], null, null, null, null);
    }

    /**
     * @param list<CollectedSiteEndpoint>|null $endpoints
     */
    public static function ok(
        ?bool $appDebug,
        ?string $appEnv,
        ?string $appName,
        ?array $endpoints,
        ?CollectedLastLoggedAt $lastLoggedAt,
        ?bool $maintenanceMode,
        ?string $queueDriver,
        ?CollectedScheduler $scheduler,
    ): self {
        return new self(
            SiteReportStatus::OK,
            $appDebug,
            $appEnv,
            $appName,
            $endpoints,
            $lastLoggedAt,
            $maintenanceMode,
            $queueDriver,
            $scheduler,
        );
    }

    public static function unauthorised(): self
    {
        return new self(SiteReportStatus::UNAUTHORISED, null, null, null, [], null, null, null, null);
    }

    public static function unknown(): self
    {
        return new self(SiteReportStatus::UNKNOWN, null, null, null, [], null, null, null, null);
    }
}
