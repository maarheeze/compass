<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\Requests\DataNavigationTabsRequest;
use Maarheeze\Compass\Http\Requests\OperationNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\DataNavigationTab;
use Maarheeze\Compass\View\OperationNavigationTab;
use Webmozart\Assert\Assert;

test('alert button renders the navigation alert button', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_ALERT_BUTTON));

    $response->assertViewIs('compass::components.navigation-alert-button');
});

test('data tabs render the navigation data tabs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_DATA_TABS));

    $response->assertViewIs('compass::components.navigation-data-tabs');
});

test('data tabs hand over the active data navigation tab of the url', function (): void {
    $dataNavigationTab = Assert::isInstanceOf(fake()->randomElement(DataNavigationTab::cases()), DataNavigationTab::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_DATA_TABS, [DataNavigationTabsRequest::ACTIVE_PARAMETER => $dataNavigationTab->value]));

    $response->assertViewHas('activeDataNavigationTab', $dataNavigationTab);
});

test('data tabs hand over no active data navigation tab without one in the url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_DATA_TABS));

    $response->assertViewHas('activeDataNavigationTab', static function (?DataNavigationTab $activeDataNavigationTab): bool {
        return $activeDataNavigationTab === null;
    });
});

test('data tabs reject an unknown active tab', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_DATA_TABS, [DataNavigationTabsRequest::ACTIVE_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(DataNavigationTabsRequest::ACTIVE_PARAMETER);
});

test('operation tabs render the navigation operation tabs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS));

    $response->assertViewIs('compass::components.navigation-operation-tabs');
});

test('operation tabs hand over the active operation navigation tab of the url', function (): void {
    $operationNavigationTab = Assert::isInstanceOf(fake()->randomElement(OperationNavigationTab::cases()), OperationNavigationTab::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS, [OperationNavigationTabsRequest::ACTIVE_PARAMETER => $operationNavigationTab->value]));

    $response->assertViewHas('activeOperationNavigationTab', $operationNavigationTab);
});

test('operation tabs hand over no active operation navigation tab without one in the url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS));

    $response->assertViewHas('activeOperationNavigationTab', static function (?OperationNavigationTab $activeOperationNavigationTab): bool {
        return $activeOperationNavigationTab === null;
    });
});

test('operation tabs reject an unknown active tab', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_NAVIGATION_OPERATION_TABS, [OperationNavigationTabsRequest::ACTIVE_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(OperationNavigationTabsRequest::ACTIVE_PARAMETER);
});
