<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Composers\NavigationComposer;
use Webmozart\Assert\Assert;

test('user is the signed in user', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $navigationUser = Assert::isInstanceOf($navigationView->getData()['user'], User::class);
    expect($navigationUser->is($user))
        ->toBeTrue();
});

test('channel name is the name of the compass channel', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['channelName'])
        ->toBe(CompassChannel::NAME);
});

test('dashboard url is the url of the dashboard', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['dashboardUrl'])
        ->toBe(route(RouteName::DASHBOARD));
});

test('logout url is the url of the logout', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['logoutUrl'])
        ->toBe(route(RouteName::LOGOUT));
});

test('settings url is the url of the settings', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['settingsUrl'])
        ->toBe(route(RouteName::SETTINGS_EDIT));
});
