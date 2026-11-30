<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteEndpoint\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\SiteEndpointChecked;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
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
        Context $context,
        Dispatcher $events,
        HttpFactory $http,
        HttpExchangeLogger $httpExchangeLogger,
    ): void {
        $site = $this->siteEndpoint->siteReport->site;
        $url = sprintf('%s/%s', rtrim($site->url, '/'), ltrim($this->siteEndpoint->path->toString(), '/'));

        $context->add('site', $site->name);
        $context->add('path', $this->siteEndpoint->path->toString());

        $response = $this->getResponse($http, $httpExchangeLogger, $url);

        $siteEndpointCheck = SiteEndpointCheck::query()->create([
            'site_id' => $site->id,
            'path' => $this->siteEndpoint->path,
            'url' => $url,
            'status_code' => $response?->status(),
            'state' => $this->siteEndpointState($response),
        ]);

        $this->siteEndpoint->update([
            'due_at' => $siteEndpointCheck->created_at->addMinutes($this->siteEndpoint->frequency_minutes),
        ]);

        $collectorLogger->debug('Endpoint checked', [
            'status_code' => $siteEndpointCheck->status_code,
            'state' => $siteEndpointCheck->state->value,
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

    private function getResponse(HttpFactory $http, HttpExchangeLogger $httpExchangeLogger, string $url): ?Response
    {
        try {
            return $http
                ->withMiddleware($httpExchangeLogger)
                ->withoutRedirecting()
                ->timeout(10)
                ->get($url);
        } catch (ConnectionException) {
            return null;
        }
    }

    private function siteEndpointState(?Response $response): SiteEndpointState
    {
        if ($response?->successful() === true) {
            return SiteEndpointState::UP;
        }

        return SiteEndpointState::DOWN;
    }
}
