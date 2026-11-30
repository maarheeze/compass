<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Authentication;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response as ClientResponse;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Symfony\Component\HttpFoundation\Response;

use function in_array;
use function sprintf;

readonly class OrganisationMembership
{
    private const array NOT_A_MEMBER_STATUSES = [
        Response::HTTP_UNAUTHORIZED,
        Response::HTTP_FORBIDDEN,
        Response::HTTP_NOT_FOUND,
    ];

    public function __construct(
        private HttpFactory $http,
        private HttpExchangeLogger $httpExchangeLogger,
        private string $organisation,
    ) {
    }

    /**
     * @throws MembershipNotAnswered
     */
    public function isActiveMember(string $githubToken): bool
    {
        try {
            $membership = $this->http
                ->withMiddleware($this->httpExchangeLogger)
                ->withToken($githubToken)
                ->acceptJson()
                ->get(sprintf('https://api.github.com/user/memberships/orgs/%s', $this->organisation));
        } catch (ConnectionException) {
            throw new MembershipNotAnswered();
        }

        if ($this->isRateLimited($membership)) {
            throw new MembershipNotAnswered();
        }

        if (in_array($membership->status(), self::NOT_A_MEMBER_STATUSES, true)) {
            return false;
        }

        if (!$membership->successful()) {
            throw new MembershipNotAnswered();
        }

        return $membership->json('state') === 'active';
    }

    private function isRateLimited(ClientResponse $membership): bool
    {
        return $membership->status() === Response::HTTP_FORBIDDEN
            && $membership->header('x-ratelimit-remaining') === '0';
    }
}
