<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\PackageVersionCountCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('show contains the alerts that are not done, newest first within a level', function (): void {
    $earlierAlert = Alert::factory()
        ->resolved()
        ->siteEndpointDown()
        ->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $laterAlert = Alert::factory()
        ->active()
        ->siteEndpointDown()
        ->create(['created_at' => fake()->dateTimeBetween('-1 month')]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts) use ($earlierAlert, $laterAlert): bool {
        return $alerts->count() === 2
            && $alerts->first()?->id->equals($laterAlert->id)
            && $alerts->last()?->id->equals($earlierAlert->id);
    });
});

test('show lists the alerts with the highest level first', function (): void {
    $noticeAlert = Alert::factory()
        ->active()
        ->siteBehind()
        ->create(['created_at' => fake()->dateTimeBetween('-1 month')]);
    $criticalAlert = Alert::factory()
        ->active()
        ->siteEndpointDown()
        ->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts) use ($criticalAlert, $noticeAlert): bool {
        return $alerts->count() === 2
            && $alerts->first()?->id->equals($criticalAlert->id)
            && $alerts->last()?->id->equals($noticeAlert->id);
    });
});

test('show leaves done alerts out of the alerts', function (): void {
    Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts): bool {
        return $alerts->isEmpty();
    });
});

test('show loads the assignee of the alerts', function (): void {
    Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts): bool {
        return $alerts->sole()->relationLoaded('assignee');
    });
});

test('show links to the recent alerts', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('recentAlertsUrl', route(RouteName::ALERTS));
});

test('show runs no more queries for three alerts than for one', function (): void {
    Alert::factory()
        ->active()
        ->siteEndpointDown()
        ->for(User::factory(), 'assignee')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $connection = $this->application()->make(Connection::class);
    $connection->enableQueryLog();
    $this->get(route(RouteName::DASHBOARD));
    $queryCountForOneAlert = count($connection->getQueryLog());
    Alert::factory()
        ->count(2)
        ->active()
        ->siteEndpointDown()
        ->for(User::factory(), 'assignee')
        ->create();
    $connection->flushQueryLog();

    $this->get(route(RouteName::DASHBOARD));

    expect(count($connection->getQueryLog()))
        ->toBeLessThanOrEqual($queryCountForOneAlert);
});

test('show links the alerts to their live url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('alertsLiveUrl', route(RouteName::LIVE_DASHBOARD_ALERTS));
});

test('alerts renders the dashboard alerts', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_DASHBOARD_ALERTS));

    $response->assertViewIs('compass::components.dashboard-alerts');
});

test('alerts contains the alerts that are not done', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_DASHBOARD_ALERTS));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts) use ($alert): bool {
        return $alerts->sole()->is($alert);
    });
});

test('alerts links the alerts to their live url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_DASHBOARD_ALERTS));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_DASHBOARD_ALERTS));
});

test('show contains the configured dashboard packages', function (): void {
    $dashboardPackageNames = [sprintf('%s/%s', fake()->slug(), fake()->slug())];
    $this->setConfiguration('compass.dashboard_packages', $dashboardPackageNames);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('dashboardPackageNames', $dashboardPackageNames);
});

test('show refuses a dashboard package that is not a string', function (): void {
    $this->setConfiguration('compass.dashboard_packages', [fake()->randomNumber()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertServerError();
});

test('show contains the version counts of the dashboard packages', function (): void {
    $lockedPackage = ComposerLockPackage::factory()->create();
    $this->setConfiguration('compass.dashboard_packages', [$lockedPackage->name]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertViewHas('packageVersionCounts', static function (PackageVersionCountCollection $packageVersionCounts) use ($lockedPackage): bool {
        return $packageVersionCounts->sole()->packageName === $lockedPackage->name;
    });
});
