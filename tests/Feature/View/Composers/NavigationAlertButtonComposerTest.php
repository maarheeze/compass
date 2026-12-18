<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Collections\AlertLevelCountCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Composers\NavigationAlertButtonComposer;
use Webmozart\Assert\Assert;

test('has alerts is true with an alert that is not done', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->active()
        ->create();

    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    expect($navigationAlertButtonView->getData()['hasAlerts'])
        ->toBeTrue();
});

test('has alerts is false with only a done alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->done()
        ->create();

    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    expect($navigationAlertButtonView->getData()['hasAlerts'])
        ->toBeFalse();
});

test('has alerts is false without an alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    expect($navigationAlertButtonView->getData()['hasAlerts'])
        ->toBeFalse();
});

test('alert level counts count the alerts that are not muted', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->siteEndpointDown()
        ->active()
        ->create();
    Alert::factory()
        ->siteBehind()
        ->active()
        ->muted()
        ->create();

    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    $alertLevelCounts = Assert::isInstanceOf($navigationAlertButtonView->getData()['alertLevelCounts'], AlertLevelCountCollection::class);
    expect($alertLevelCounts->sole()->count)
        ->toBe(1);
});

test('alert level counts are empty with only a muted alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->active()
        ->muted()
        ->create();

    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    $alertLevelCounts = Assert::isInstanceOf($navigationAlertButtonView->getData()['alertLevelCounts'], AlertLevelCountCollection::class);
    expect($alertLevelCounts)
        ->toBeEmpty();
});

test('dashboard url is the url of the dashboard', function (): void {
    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    expect($navigationAlertButtonView->getData()['dashboardUrl'])
        ->toBe(route(RouteName::DASHBOARD));
});

test('live url is the live url of the alert button', function (): void {
    $navigationAlertButtonComposer = $this->application()->make(NavigationAlertButtonComposer::class);
    $navigationAlertButtonView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation-alert-button');
    $navigationAlertButtonComposer->compose($navigationAlertButtonView);

    expect($navigationAlertButtonView->getData()['liveUrl'])
        ->toBe(route(RouteName::LIVE_NAVIGATION_ALERT_BUTTON));
});
