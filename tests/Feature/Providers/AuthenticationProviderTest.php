<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Laravel\Socialite\Two\GithubProvider;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('guard signs in compass users', function (): void {
    $user = User::factory()->create();
    $guard = $this->application()
        ->make(AuthenticationFactory::class)
        ->guard(AuthenticationProvider::GUARD);

    $guard->loginUsingId($user->getKey());

    $this->assertAuthenticatedAs($user, AuthenticationProvider::GUARD);
});

test('guard signs in compass users from their remember me cookie', function (): void {
    $user = User::factory()->create();
    $guard = $this->application()
        ->make(AuthenticationFactory::class)
        ->guard(AuthenticationProvider::GUARD);
    $this->withCookie(
        $guard->getRecallerName(),
        sprintf('%s|%s|', $user->getAuthIdentifier(), $user->getRememberToken()),
    );

    $this->get(route(RouteName::DASHBOARD));

    $this->assertAuthenticatedAs($user, AuthenticationProvider::GUARD);
});

test('guard remembers compass users for the configured minutes', function (): void {
    $rememberSeconds = $this->application()
        ->make(ConfigurationRepository::class)
        ->integer('compass.authentication.remember_minutes') * 60;
    $guard = $this->application()
        ->make(AuthenticationFactory::class)
        ->guard(AuthenticationProvider::GUARD);
    $signedInFrom = time();

    $guard->login(User::factory()->create(), true);
    $recallerExpiresAt = $guard
        ->getCookieJar()
        ->queued($guard->getRecallerName())
        ?->getExpiresTime();

    expect($recallerExpiresAt)
        ->toBeGreaterThanOrEqual($signedInFrom + $rememberSeconds)
        ->toBeLessThanOrEqual(time() + $rememberSeconds);
});

test('github provider sends github back to the callback route', function (): void {
    $request = $this->application()->make(Request::class);
    $request->setLaravelSession($this->application()->make(Session::class));

    $github = $this->application()->make(GithubProvider::class);
    $authorisationUrl = $github->redirect()->getTargetUrl();

    parse_str((string) parse_url($authorisationUrl, PHP_URL_QUERY), $query);

    expect($query['redirect_uri'])
        ->toBe(route(RouteName::GITHUB_CALLBACK));
});

test('github provider uses the configured client id', function (): void {
    $clientId = fake()->uuid();
    $this->setConfiguration('compass.authentication.github.client_id', $clientId);

    $request = $this->application()->make(Request::class);
    $request->setLaravelSession($this->application()->make(Session::class));

    $github = $this->application()->make(GithubProvider::class);
    $authorisationUrl = $github->redirect()->getTargetUrl();

    parse_str((string) parse_url($authorisationUrl, PHP_URL_QUERY), $query);

    expect($query['client_id'])
        ->toBe($clientId);
});
