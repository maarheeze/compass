<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Http\Client\Response;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SecurityAlerts\CollectedSecurityAlert;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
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
     * @return Generator<int, CollectedSecurityAlertCollection>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function securityAlerts(): Generator
    {
        $pageUrl = sprintf(
            'orgs/%s/dependabot/alerts?%s',
            $this->organisation,
            http_build_query(['state' => 'open', 'per_page' => self::PAGE_SIZE]),
        );

        do {
            $response = $this->gitHubClient->get($pageUrl);
            $collectedSecurityAlerts = new CollectedSecurityAlertCollection();

            foreach (Assert::isList($response->json()) as $alertResponse) {
                $collectedSecurityAlerts->push(
                    $this->getCollectedSecurityAlert(Assert::isArray($alertResponse)),
                );
            }

            yield $collectedSecurityAlerts;

            $pageUrl = $this->getNextPageUrl($response);
        } while ($pageUrl !== null);
    }

    /**
     * @param array<mixed> $alertResponse
     */
    private function getCollectedSecurityAlert(array $alertResponse): CollectedSecurityAlert
    {
        $repositoryFullName = Assert::string(Assert::isArray($alertResponse['repository'])['full_name']);
        $packageResponse = Assert::isArray(Assert::isArray($alertResponse['dependency'])['package']);
        $securityAdvisoryResponse = Assert::isArray($alertResponse['security_advisory']);

        return new CollectedSecurityAlert(
            $repositoryFullName,
            sprintf('%s#%d', $repositoryFullName, Assert::integer($alertResponse['number'])),
            SecurityAlertSeverity::from(Assert::string($securityAdvisoryResponse['severity'])),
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
