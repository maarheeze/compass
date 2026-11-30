<?php

declare(strict_types=1);

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Request;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\User as OAuthUser;
use Maarheeze\Compass\Authentication\AuthenticationExpired;
use Maarheeze\Compass\Authentication\GitHubAuthentication;
use Maarheeze\Compass\Authentication\NotAnOrganisationMember;
use Maarheeze\Compass\Authentication\NoVerifiedEmail;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\Tests\Fakes\FakeGithubProvider;

test('authorisation url points to github', function (): void {
    $request = $this->application()->make(Request::class);
    $request->setLaravelSession($this->application()->make(Session::class));

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $authorisationUrl = $githubAuthentication->authorisationUrl();

    expect($authorisationUrl)
        ->toStartWith('https://github.com/login/oauth/authorize?');
});

test('authorisation url carries the state kept in the session', function (): void {
    $session = $this->application()->make(Session::class);
    $request = $this->application()->make(Request::class);
    $request->setLaravelSession($session);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $authorisationUrl = $githubAuthentication->authorisationUrl();

    parse_str((string) parse_url($authorisationUrl, PHP_URL_QUERY), $query);
    expect($query['state'])
        ->toBe($session->get('state'));
});

test('callback signs in an active member', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $user = $githubAuthentication->callback();

    $this->assertAuthenticatedAs($user, AuthenticationProvider::GUARD);
});

test('callback stores the github user', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();

    $this->assertDatabaseHas(User::class, [
        'github_id' => $oauthUser->getId(),
        'nickname' => $oauthUser->getNickname(),
        'name' => $oauthUser->getName(),
        'email' => $oauthUser->getEmail(),
        'avatar_url' => $oauthUser->getAvatar(),
    ]);
});

test('callback checks the membership of the organisation with the user token', function (): void {
    $organisation = fake()->slug();
    $this->setConfiguration('compass.authentication.github.organisation', $organisation);

    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();

    $http->assertSent(static function (HttpRequest $request) use ($oauthUser, $organisation): bool {
        if ($request->url() !== sprintf('https://api.github.com/user/memberships/orgs/%s', $organisation)) {
            return false;
        }

        return $request->hasHeader('Authorization', sprintf('Bearer %s', $oauthUser->token));
    });
});

test('callback refuses a pending member', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'pending'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();
})->throws(NotAnOrganisationMember::class);

test('callback refuses a non member', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 404)]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();
})->throws(NotAnOrganisationMember::class);

test('callback refuses a state that is not in the session', function (): void {
    $request = $this->application()->make(Request::class);
    $request->setLaravelSession($this->application()->make(Session::class));
    $this->application()->instance(
        GithubProvider::class,
        new GithubProvider($request, fake()->uuid(), fake()->sha1(), fake()->url()),
    );

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();
})->throws(AuthenticationExpired::class);

test('callback refuses an active member without a verified email', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => null,
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();
})->throws(NoVerifiedEmail::class);

test('callback refuses a member whose membership github does not answer', function (): void {
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => fake()->randomNumber(),
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 500)]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();
})->throws(NotAnOrganisationMember::class);

test('callback clears the sign out of a returning member', function (): void {
    $signedOutUser = User::factory()->signedOut()->create();
    $oauthUser = new OAuthUser()
        ->setToken(fake()->sha1())
        ->map([
            'id' => $signedOutUser->github_id,
            'nickname' => fake()->userName(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => fake()->imageUrl(),
        ]);
    $this->application()->instance(GithubProvider::class, new FakeGithubProvider($this->application()->make(Request::class), $oauthUser));

    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $githubAuthentication = $this->application()->make(GitHubAuthentication::class);
    $githubAuthentication->callback();

    $this->assertDatabaseHas(User::class, [
        'id' => $signedOutUser->id,
        'signed_out_at' => null,
    ]);
});
