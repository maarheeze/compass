<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports\Client;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteReports\CollectedLastLoggedAt;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduledTask;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduler;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

use function array_key_exists;
use function is_array;

readonly class SiteQuery
{
    private const string CLIENT_HEADER = 'X-Compass-Client';
    private const array REPORT_FIELD_NAMES = [
        'app_debug',
        'app_env',
        'app_name',
        'endpoints',
        'last_logged_at',
        'maintenance_mode',
        'queue_driver',
        'scheduler',
    ];

    public function __construct(
        private SiteClient $siteClient,
    ) {
    }

    /**
     * @throws ClientRequestFailed
     */
    public function report(SiteReport $siteReport, string $key): ClientReport
    {
        $reportResponse = $this->getReportResponse($this->siteClient->post($siteReport, $key));

        try {
            return $this->getClientReport($reportResponse);
        } catch (InvalidArgumentException $exception) {
            throw new ClientIncorrect(previous: $exception);
        }
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function getClientReport(array $reportResponse): ClientReport
    {
        Assert::isMap($reportResponse);
        Assert::true($this->hasReportField($reportResponse));

        return new ClientReport(
            $this->getOptionalBoolean($reportResponse, 'app_debug'),
            $this->getOptionalString($reportResponse, 'app_env'),
            $this->getOptionalString($reportResponse, 'app_name'),
            $this->getEndpoints($reportResponse),
            $this->getLastLoggedAt($reportResponse),
            $this->getOptionalBoolean($reportResponse, 'maintenance_mode'),
            $this->getOptionalString($reportResponse, 'queue_driver'),
            $this->getScheduler($reportResponse),
        );
    }

    /**
     * @param array<string, mixed> $endpointResponse
     */
    private function getEndpoint(array $endpointResponse): CollectedSiteEndpoint
    {
        Assert::keyExists($endpointResponse, 'path');
        Assert::keyExists($endpointResponse, 'frequency_minutes');

        return new CollectedSiteEndpoint(
            new EndpointPath(Assert::string($endpointResponse['path'])),
            Assert::positiveInteger($endpointResponse['frequency_minutes']),
        );
    }

    /**
     * @param array<mixed> $reportResponse
     *
     * @return list<CollectedSiteEndpoint>|null
     */
    private function getEndpoints(array $reportResponse): ?array
    {
        if (!array_key_exists('endpoints', $reportResponse)) {
            return null;
        }

        $collectedSiteEndpoints = [];

        foreach (Assert::isList($reportResponse['endpoints']) as $endpointResponse) {
            $collectedSiteEndpoints[] = $this->getEndpoint(Assert::isMap($endpointResponse));
        }

        return $collectedSiteEndpoints;
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function getLastLoggedAt(array $reportResponse): ?CollectedLastLoggedAt
    {
        if (!array_key_exists('last_logged_at', $reportResponse)) {
            return null;
        }

        $lastLoggedAtResponse = Assert::isMap($reportResponse['last_logged_at']);
        Assert::keyExists($lastLoggedAtResponse, 'critical');
        Assert::keyExists($lastLoggedAtResponse, 'notice');
        Assert::keyExists($lastLoggedAtResponse, 'warning');

        return new CollectedLastLoggedAt(
            $this->getMoment(Assert::nullOrString($lastLoggedAtResponse['critical'])),
            $this->getMoment(Assert::nullOrString($lastLoggedAtResponse['notice'])),
            $this->getMoment(Assert::nullOrString($lastLoggedAtResponse['warning'])),
        );
    }

    private function getMoment(?string $moment): ?CarbonImmutable
    {
        if ($moment === null) {
            return null;
        }

        return CarbonImmutable::parse($moment)->utc();
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function getOptionalBoolean(array $reportResponse, string $fieldName): ?bool
    {
        if (!array_key_exists($fieldName, $reportResponse)) {
            return null;
        }

        return Assert::boolean($reportResponse[$fieldName]);
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function getOptionalString(array $reportResponse, string $fieldName): ?string
    {
        if (!array_key_exists($fieldName, $reportResponse)) {
            return null;
        }

        return Assert::string($reportResponse[$fieldName]);
    }

    /**
     * @return array<mixed>
     *
     * @throws ClientRequestFailed
     */
    private function getReportResponse(Response $response): array
    {
        if (!$response->hasHeader(self::CLIENT_HEADER)) {
            throw new ClientUnknown();
        }

        if ($response->unauthorized()) {
            throw new ClientUnauthorised();
        }

        if (!$response->ok()) {
            throw new ClientIncorrect(previous: $response->toException());
        }

        $reportResponse = $response->json();

        if (!is_array($reportResponse)) {
            throw new ClientIncorrect();
        }

        return $reportResponse;
    }

    /**
     * @param array<string, mixed> $scheduledTaskResponse
     */
    private function getScheduledTask(array $scheduledTaskResponse): CollectedScheduledTask
    {
        Assert::keyExists($scheduledTaskResponse, 'command');
        Assert::keyExists($scheduledTaskResponse, 'expression');

        return new CollectedScheduledTask(
            Assert::string($scheduledTaskResponse['command']),
            Assert::string($scheduledTaskResponse['expression']),
        );
    }

    /**
     * @param list<mixed> $scheduledTasksResponse
     *
     * @return list<CollectedScheduledTask>
     */
    private function getScheduledTasks(array $scheduledTasksResponse): array
    {
        $collectedScheduledTasks = [];

        foreach ($scheduledTasksResponse as $scheduledTaskResponse) {
            $collectedScheduledTasks[] = $this->getScheduledTask(Assert::isMap($scheduledTaskResponse));
        }

        return $collectedScheduledTasks;
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function getScheduler(array $reportResponse): ?CollectedScheduler
    {
        if (!array_key_exists('scheduler', $reportResponse)) {
            return null;
        }

        $schedulerResponse = Assert::isMap($reportResponse['scheduler']);
        Assert::keyExists($schedulerResponse, 'last_ran_at');
        Assert::keyExists($schedulerResponse, 'tasks');

        return new CollectedScheduler(
            $this->getMoment(Assert::nullOrString($schedulerResponse['last_ran_at'])),
            $this->getScheduledTasks(Assert::isList($schedulerResponse['tasks'])),
        );
    }

    /**
     * @param array<mixed> $reportResponse
     */
    private function hasReportField(array $reportResponse): bool
    {
        foreach (self::REPORT_FIELD_NAMES as $reportFieldName) {
            if (array_key_exists($reportFieldName, $reportResponse)) {
                return true;
            }
        }

        return false;
    }
}
