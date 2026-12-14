<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Http\Client\Response;
use Maarheeze\Compass\Collections\CollectedDependabotSecurityAlertCollection;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\CollectedDependabotSecurityAlert;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertSeverity;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Webmozart\Assert\Assert;

use function http_build_query;
use function preg_match;
use function sprintf;

readonly class DependabotSecurityAlertsQuery
{
    private const int PAGE_SIZE = 100;

    public function __construct(
        private GitHubClient $gitHubClient,
        private string $organisation,
    ) {
    }

    /**
     * @return Generator<int, CollectedDependabotSecurityAlertCollection>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function dependabotSecurityAlerts(): Generator
    {
        $pageUrl = sprintf(
            'orgs/%s/dependabot/alerts?%s',
            $this->organisation,
            http_build_query(['state' => 'open', 'per_page' => self::PAGE_SIZE]),
        );

        do {
            $response = $this->gitHubClient->get($pageUrl);
            $collectedDependabotSecurityAlerts = new CollectedDependabotSecurityAlertCollection();

            foreach (Assert::isList($response->json()) as $alertResponse) {
                $collectedDependabotSecurityAlerts->push(
                    $this->getCollectedDependabotSecurityAlert(Assert::isArray($alertResponse)),
                );
            }

            yield $collectedDependabotSecurityAlerts;

            $pageUrl = $this->getNextPageUrl($response);
        } while ($pageUrl !== null);
    }

    /**
     * @param array<mixed> $alertResponse
     */
    private function getCollectedDependabotSecurityAlert(array $alertResponse): CollectedDependabotSecurityAlert
    {
        $repositoryFullName = Assert::string(Assert::isArray($alertResponse['repository'])['full_name']);
        $packageResponse = Assert::isArray(Assert::isArray($alertResponse['dependency'])['package']);
        $securityAdvisoryResponse = Assert::isArray($alertResponse['security_advisory']);

        return new CollectedDependabotSecurityAlert(
            $repositoryFullName,
            sprintf('%s#%d', $repositoryFullName, Assert::integer($alertResponse['number'])),
            DependabotSecurityAlertSeverity::from(Assert::string($securityAdvisoryResponse['severity'])),
            Assert::string($packageResponse['name']),
            Assert::string($packageResponse['ecosystem']),
            Assert::string($securityAdvisoryResponse['summary']),
            Assert::string($alertResponse['html_url']),
            CarbonImmutable::parse(Assert::string($alertResponse['created_at'])),
        );
    }

    private function getNextPageUrl(Response $response): ?string
    {
        if (preg_match('/<([^>]+)>;\s*rel="next"/', $response->header('Link'), $nextLinkMatches) !== 1) {
            return null;
        }

        return $nextLinkMatches[1];
    }
}
