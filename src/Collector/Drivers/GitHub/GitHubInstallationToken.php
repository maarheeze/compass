<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

use function is_string;
use function sprintf;

readonly class GitHubInstallationToken implements GitHubToken
{
    private const int RENEWAL_MARGIN_SECONDS = 300;

    public function __construct(
        private CacheRepository $cache,
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private GitHubAppJsonWebToken $gitHubAppJsonWebToken,
        private HttpFactory $http,
        private HttpExchangeLogger $httpExchangeLogger,
        private string $installationId,
        private RequestBudget $requestBudget,
        private string $source,
    ) {
    }

    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function token(): string
    {
        $cacheKey = sprintf('compass-github-installation-token:%s', $this->source);
        $cachedToken = $this->cache->get($cacheKey);

        if (is_string($cachedToken)) {
            $this->collectorLogger->debug('GitHub installation token taken from the cache');

            return $cachedToken;
        }

        $installationTokenResponse = $this->getInstallationTokenResponse();
        $expiresAt = CarbonImmutable::parse(Assert::string($installationTokenResponse->json('expires_at')));
        $token = Assert::string($installationTokenResponse->json('token'));

        $this->cache->put($cacheKey, $token, $expiresAt->subSeconds(self::RENEWAL_MARGIN_SECONDS));

        $this->collectorLogger->debug('GitHub installation token requested and cached until shortly before it expires', [
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        return $token;
    }

    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    private function getInstallationTokenResponse(): Response
    {
        $this->requestBudget->reserveRequest();

        try {
            $response = $this->http
                ->baseUrl(GitHubApi::BASE_URL)
                ->withMiddleware($this->httpExchangeLogger)
                ->withToken($this->gitHubAppJsonWebToken->encoded(CarbonImmutable::instance($this->clock->now())))
                ->acceptJson()
                ->post(sprintf('app/installations/%s/access_tokens', $this->installationId));
        } catch (ConnectionException $exception) {
            throw new GitHubQueryFailed($exception);
        }

        try {
            return $response->throw();
        } catch (RequestException $exception) {
            throw new GitHubQueryFailed($exception);
        }
    }
}
