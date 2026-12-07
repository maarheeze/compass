<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\Forge;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\ServerMonitors\CollectedServerMonitor;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\Server;
use UnexpectedValueException;
use Webmozart\Assert\Assert;

use function sprintf;

readonly class ServerMonitorsQuery
{
    public function __construct(
        private ForgeClient $forgeClient,
        private string $organisation,
    ) {
    }

    /**
     * @throws ForgeRequestFailed
     * @throws RequestBudgetExhausted
     */
    public function serverMonitors(Server $server): CollectedServerMonitorCollection
    {
        $collectedServerMonitors = new CollectedServerMonitorCollection();
        $cursor = null;

        do {
            $serverMonitorsResponse = $this->getServerMonitorsResponse($server, $cursor);

            foreach (Assert::isList($serverMonitorsResponse['data']) as $serverMonitorResource) {
                $collectedServerMonitors->push($this->getCollectedServerMonitor(Assert::isArray($serverMonitorResource)));
            }

            $cursor = Assert::nullOrString(Assert::isArray($serverMonitorsResponse['meta'])['next_cursor']);
        } while ($cursor !== null);

        return $collectedServerMonitors;
    }

    /**
     * @param array<mixed> $serverMonitorResource
     */
    private function getCollectedServerMonitor(array $serverMonitorResource): CollectedServerMonitor
    {
        $serverMonitorAttributes = Assert::isArray($serverMonitorResource['attributes']);

        return new CollectedServerMonitor(
            Assert::string($serverMonitorResource['id']),
            ServerMonitorType::from(Assert::string($serverMonitorAttributes['type'])),
            ServerMonitorOperator::from(Assert::string($serverMonitorAttributes['operator'])),
            (float) Assert::numeric($serverMonitorAttributes['threshold']),
            $this->getServerMonitorState(Assert::string($serverMonitorAttributes['state'])),
            $this->getServerMonitorStateChangedAt($serverMonitorAttributes),
        );
    }

    /**
     * @return array<mixed>
     *
     * @throws ForgeRequestFailed
     * @throws RequestBudgetExhausted
     */
    private function getServerMonitorsResponse(Server $server, ?string $cursor): array
    {
        $path = sprintf('orgs/%s/servers/%s/monitors', $this->organisation, $server->external_id);
        $response = $this->forgeClient->get($path, [
            'page[size]' => 100,
            'page[cursor]' => $cursor,
        ]);

        return Assert::isArray($response->json());
    }

    private function getServerMonitorState(string $state): ServerMonitorState
    {
        return match ($state) {
            'OK' => ServerMonitorState::OK,
            'ALERT' => ServerMonitorState::ALERT,
            'UNKNOWN' => ServerMonitorState::UNKNOWN,
            default => throw new UnexpectedValueException('unknown server monitor state'),
        };
    }

    /**
     * @param array<mixed> $serverMonitorAttributes
     */
    private function getServerMonitorStateChangedAt(array $serverMonitorAttributes): ?CarbonImmutable
    {
        if ($serverMonitorAttributes['state_changed_at'] === null) {
            return null;
        }

        return CarbonImmutable::parse(Assert::string($serverMonitorAttributes['state_changed_at']));
    }
}
