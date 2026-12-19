<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteEndpoint\Jobs;

use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\SiteEndpointChecked;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\SiteEndpoint\ConnectionFailure;
use Maarheeze\Compass\Collector\SiteEndpoint\SiteEndpointState;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;

use function ltrim;
use function rtrim;
use function sprintf;

class CheckSiteEndpoint implements SubjectJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly SiteEndpoint $siteEndpoint,
    ) {
    }

    public function handle(
        CollectorLogger $collectorLogger,
        ConfigurationRepository $config,
        Context $context,
        Dispatcher $events,
        HttpFactory $http,
        HttpExchangeLogger $httpExchangeLogger,
    ): void {
        $site = $this->siteEndpoint->siteReport->site;
        $url = sprintf('%s/%s', rtrim($site->url, '/'), ltrim($this->siteEndpoint->path->toString(), '/'));
        $endpointDownChecks = $config->integer('compass.endpoint_down_checks');

        $context->add('site', $site->name);
        $context->add('path', $this->siteEndpoint->path->toString());

        try {
            $response = $this->getResponse($http, $httpExchangeLogger, $url);
            $connectionFailure = null;
        } catch (ConnectionException $connectionException) {
            $response = null;
            $connectionFailure = $this->connectionFailure($connectionException);
        }

        $siteEndpointCheck = SiteEndpointCheck::query()->create([
            'site_id' => $site->id,
            'path' => $this->siteEndpoint->path,
            'url' => $url,
            'status_code' => $response?->status(),
            'connection_failure' => $connectionFailure,
            'state' => $this->siteEndpointState($response, $endpointDownChecks),
        ]);

        $this->siteEndpoint->update([
            'due_at' => $siteEndpointCheck->created_at->addMinutes(
                $this->minutesUntilNextCheck($siteEndpointCheck->state, $config),
            ),
        ]);

        $collectorLogger->debug('Endpoint checked', [
            'status_code' => $siteEndpointCheck->status_code,
            'connection_failure' => $siteEndpointCheck->connection_failure?->value,
            'state' => $siteEndpointCheck->state->value,
            'endpoint_down_checks' => $endpointDownChecks,
        ]);

        $events->dispatch(new SiteEndpointChecked($this->siteEndpoint, $siteEndpointCheck));
    }

    public function lockKey(): string
    {
        return $this->siteEndpoint->id->toString();
    }

    public function skipsSubject(): bool
    {
        return false;
    }

    public function subject(): AlertSubject&Model
    {
        return $this->siteEndpoint;
    }

    private function connectionFailure(ConnectionException $connectionException): ConnectionFailure
    {
        return match (true) {
            $connectionException->getPrevious() instanceof ConnectTimeoutException,
            $connectionException->getPrevious() instanceof NetworkTimeoutException => ConnectionFailure::TIMEOUT,
            default => ConnectionFailure::NO_CONNECTION,
        };
    }

    private function getResponse(HttpFactory $http, HttpExchangeLogger $httpExchangeLogger, string $url): Response
    {
        return $http
            ->withMiddleware($httpExchangeLogger)
            ->withoutRedirecting()
            ->timeout(10)
            ->get($url);
    }

    private function minutesUntilNextCheck(SiteEndpointState $siteEndpointState, ConfigurationRepository $config): int
    {
        return match ($siteEndpointState) {
            SiteEndpointState::DOWN_NOT_ALERTED => $config->integer('compass.endpoint_recheck_minutes'),
            SiteEndpointState::DOWN,
            SiteEndpointState::MAINTENANCE,
            SiteEndpointState::UP => $this->siteEndpoint->frequency_minutes,
        };
    }

    private function previousFailuresInARow(): int
    {
        return $this->siteEndpoint
            ->siteReport
            ->site
            ->endpointChecks()
            ->ofPath($this->siteEndpoint->path)
            ->failuresInARow()
            ->count();
    }

    private function siteEndpointState(?Response $response, int $endpointDownChecks): SiteEndpointState
    {
        return match (true) {
            $response?->successful() === true => SiteEndpointState::UP,
            $this->siteEndpoint->siteReport->maintenance_mode === true
                && $response?->status() === HttpResponse::HTTP_SERVICE_UNAVAILABLE => SiteEndpointState::MAINTENANCE,
            $this->previousFailuresInARow() + 1 >= $endpointDownChecks => SiteEndpointState::DOWN,
            default => SiteEndpointState::DOWN_NOT_ALERTED,
        };
    }
}
