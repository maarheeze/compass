<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Authentication;

use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as OAuthUser;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Webmozart\Assert\Assert;

readonly class GitHubAuthentication
{
    public function __construct(
        private AuthenticationFactory $authentication,
        private CollectorLogger $collectorLogger,
        private GithubProvider $github,
        private OrganisationMembership $organisationMembership,
    ) {
    }

    public function authorisationUrl(): string
    {
        return $this->github->redirect()->getTargetUrl();
    }

    /**
     * @throws AuthenticationExpired
     * @throws NoVerifiedEmail
     * @throws NotAnOrganisationMember
     */
    public function callback(): User
    {
        try {
            $oauthUser = $this->github->user();
        } catch (InvalidStateException) {
            throw new AuthenticationExpired();
        }

        Assert::isInstanceOf($oauthUser, OAuthUser::class);

        $this->ensureActiveMember($oauthUser->token);

        $email = $oauthUser->getEmail();

        if ($email === null) {
            throw new NoVerifiedEmail();
        }

        $avatarUrl = $oauthUser->getAvatar();
        Assert::string($avatarUrl);

        $user = User::updateOrCreate(
            ['github_id' => $oauthUser->getId()],
            [
                'nickname' => $oauthUser->getNickname(),
                'name' => $oauthUser->getName(),
                'email' => $email,
                'avatar_url' => $avatarUrl,
                'github_token' => $oauthUser->token,
                'signed_out_at' => null,
            ],
        );

        $this->authentication->guard(AuthenticationProvider::GUARD)->login($user, true);
        $this->collectorLogger->info('User signed in', ['user' => $user->nickname]);

        return $user;
    }

    /**
     * @throws NotAnOrganisationMember
     */
    private function ensureActiveMember(string $githubToken): void
    {
        try {
            $isActiveMember = $this->organisationMembership->isActiveMember($githubToken);
        } catch (MembershipNotAnswered) {
            throw new NotAnOrganisationMember();
        }

        if (!$isActiveMember) {
            throw new NotAnOrganisationMember();
        }
    }
}
