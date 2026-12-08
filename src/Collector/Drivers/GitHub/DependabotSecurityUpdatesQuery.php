<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Illuminate\Http\Client\Response;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\CollectedDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Webmozart\Assert\Assert;

use function sprintf;

readonly class DependabotSecurityUpdatesQuery
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private GitHubClient $gitHubClient,
        private string $organisation,
    ) {
    }

    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function dependabotSecurityUpdates(string $repositoryName): CollectedDependabotSecurityUpdates
    {
        try {
            $response = $this->gitHubClient->get(sprintf(
                'repos/%s/%s/automated-security-fixes',
                $this->organisation,
                $repositoryName,
            ));
        } catch (GitHubAnsweredNotFound) {
            $this->collectorLogger->debug('Dependabot security updates disabled, GitHub answered that Dependabot is not enabled');

            return new CollectedDependabotSecurityUpdates(DependabotSecurityUpdatesState::DISABLED);
        }

        return new CollectedDependabotSecurityUpdates($this->getDependabotSecurityUpdatesState($response));
    }

    private function getDependabotSecurityUpdatesState(Response $response): DependabotSecurityUpdatesState
    {
        return match (true) {
            !Assert::boolean($response->json('enabled')) => DependabotSecurityUpdatesState::DISABLED,
            Assert::boolean($response->json('paused')) => DependabotSecurityUpdatesState::PAUSED,
            default => DependabotSecurityUpdatesState::ENABLED,
        };
    }
}
