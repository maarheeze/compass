<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports\Client;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Console\InspectSitesCommand;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Scheduling\ScheduledCommands;

readonly class SiteClient
{
    public function __construct(
        private string $defaultPath,
        private HttpFactory $http,
        private HttpExchangeLogger $httpExchangeLogger,
        private ScheduledCommands $scheduledCommands,
        private UrlGenerator $urlGenerator,
    ) {
    }

    /**
     * @throws ClientUnreachable
     */
    public function post(SiteReport $siteReport, string $key): Response
    {
        try {
            return $this->http
                ->baseUrl($siteReport->site->url)
                ->withMiddleware($this->httpExchangeLogger)
                ->withToken($key)
                ->acceptJson()
                ->timeout(10)
                ->post($this->reportPath($siteReport), $this->compassApiFields());
        } catch (ConnectionException $exception) {
            throw new ClientUnreachable(previous: $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    private function compassApiFields(): array
    {
        $siteReportsNextRunAt = $this->scheduledCommands
            ->all()
            ->withCommand(InspectSitesCommand::SIGNATURE)
            ?->nextRunAt;

        if ($siteReportsNextRunAt === null) {
            return [];
        }

        return [
            'compass_api_url' => $this->urlGenerator->route(RouteName::API_CLIENT->value),
            'compass_api_url_valid_until' => $siteReportsNextRunAt->addHour()->toIso8601String(),
        ];
    }

    private function reportPath(SiteReport $siteReport): string
    {
        $siteClientSettings = $siteReport->site->clientSettings()->firstOrNew();

        if ($siteClientSettings->path === null) {
            return $this->defaultPath;
        }

        return $siteClientSettings->path;
    }
}
