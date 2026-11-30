<?php

declare(strict_types=1);

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Webmozart\Assert\Assert;

test('the remember cookie is sent back with its value', function (): void {
    $sessionGuard = Assert::isInstanceOf(
        $this->application()
            ->make(AuthenticationFactory::class)
            ->guard(AuthenticationProvider::GUARD),
        SessionGuard::class,
    );
    $rememberCookieValue = fake()->sha256();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this
        ->withCookie($sessionGuard->getRecallerName(), $rememberCookieValue)
        ->get(route(RouteName::DASHBOARD));

    $response->assertCookie($sessionGuard->getRecallerName(), $rememberCookieValue);
});

test('the remember cookie is sent back to expire after the remember minutes', function (): void {
    $rememberMinutes = fake()->numberBetween(60, 10080);
    $this->setConfiguration('compass.authentication.remember_minutes', $rememberMinutes);
    $sessionGuard = Assert::isInstanceOf(
        $this->application()
            ->make(AuthenticationFactory::class)
            ->guard(AuthenticationProvider::GUARD),
        SessionGuard::class,
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $requestedAt = time();

    $response = $this
        ->withCookie($sessionGuard->getRecallerName(), fake()->sha256())
        ->get(route(RouteName::DASHBOARD));

    expect($response->getCookie($sessionGuard->getRecallerName(), false)?->getExpiresTime())
        ->toBeGreaterThanOrEqual($requestedAt + $rememberMinutes * 60)
        ->toBeLessThanOrEqual(time() + $rememberMinutes * 60);
});

test('no remember cookie is sent for a request without one', function (): void {
    $sessionGuard = Assert::isInstanceOf(
        $this->application()
            ->make(AuthenticationFactory::class)
            ->guard(AuthenticationProvider::GUARD),
        SessionGuard::class,
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertCookieMissing($sessionGuard->getRecallerName());
});
