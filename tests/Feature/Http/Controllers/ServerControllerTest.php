<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Webmozart\Assert\Assert;

test('index contains the servers', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVERS));

    $response->assertViewHas('servers', static function (LengthAwarePaginator $viewServers) use ($server): bool {
        return Assert::isInstanceOf($viewServers->sole(), Server::class)->is($server);
    });
});

test('show contains the server', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $server));

    $response->assertViewHas('server', static function (Server $viewServer) use ($server): bool {
        return $viewServer->is($server);
    });
});

test('show contains the alerts of the server that are not done', function (): void {
    $server = Server::factory()->create();
    $alert = Alert::factory()
        ->active()
        ->for($server, 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $server));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts) use ($alert): bool {
        return Assert::isInstanceOf($viewAlerts->sole(), Alert::class)->is($alert);
    });
});

test('show contains the alerts of the monitors of the server that are not done', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();
    $serverMonitorAlert = Alert::factory()
        ->serverMonitorAlert()
        ->active()
        ->for($serverMonitor, 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $serverMonitor->server));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts) use ($serverMonitorAlert): bool {
        return Assert::isInstanceOf($viewAlerts->sole(), Alert::class)->is($serverMonitorAlert);
    });
});

test('show contains the checks of the server that apply', function (): void {
    $server = Server::factory()->create();
    $applicableAlertCheck = AlertCheck::factory()
        ->for($server, 'subject')
        ->create(['condition' => fake()->randomElement([ConditionState::ACTIVE, ConditionState::RESOLVED])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $server));

    $response->assertViewHas(
        'alertChecks',
        static function (AlertCheckCollection $viewAlertChecks) use ($applicableAlertCheck): bool {
            return $viewAlertChecks->sole()->is($applicableAlertCheck);
        },
    );
});

test('show links to the recent alerts of the server', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $server));

    $response->assertViewHas('recentAlertsUrl', route(RouteName::ALERTS, AlertHistoryEntryFilter::serverRouteParameters($server)));
});

test('sites contains only the sites on the server', function (): void {
    $site = Site::factory()->create();
    Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER_SITES, $site->server));

    $response->assertViewHas('sites', static function (SiteCollection $viewSites) use ($site): bool {
        return Assert::isInstanceOf($viewSites->sole(), Site::class)->is($site);
    });
});

test('show contains the monitors of the server', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();
    ServerMonitor::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $serverMonitor->server));

    $response->assertViewHas('serverMonitors', static function (ServerMonitorCollection $viewServerMonitors) use ($serverMonitor): bool {
        return Assert::isInstanceOf($viewServerMonitors->sole(), ServerMonitor::class)->is($serverMonitor);
    });
});

test('show contains the required monitors the server is missing', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $requiredServerMonitor->server));

    $response->assertViewHas(
        'missingRequiredServerMonitors',
        static function (RequiredServerMonitorCollection $viewMissingRequiredServerMonitors) use ($requiredServerMonitor): bool {
            return Assert::isInstanceOf($viewMissingRequiredServerMonitors->sole(), RequiredServerMonitor::class)->is($requiredServerMonitor);
        },
    );
});
