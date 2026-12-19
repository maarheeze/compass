<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Alerts\AlertConfirmation;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Collections\AlertHistoryEntryCollection;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\Requests\AlertRowRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\AlertRowTarget;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

test('show contains the alert', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, $alert));

    $response->assertViewHas('alert', static function (Alert $viewAlert) use ($alert): bool {
        return $viewAlert->is($alert);
    });
});

test('show contains the history entries of the alert, newest first', function (): void {
    $alert = Alert::factory()->create();
    $earlierAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'alert_id' => $alert->id,
        'occurred_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $laterAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'alert_id' => $alert->id,
        'occurred_at' => fake()->dateTimeBetween('-1 month'),
    ]);
    AlertHistoryEntry::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, $alert));

    $response->assertViewHas(
        'historyEntries',
        static function (
            AlertHistoryEntryCollection $historyEntries,
        ) use (
            $earlierAlertHistoryEntry,
            $laterAlertHistoryEntry,
        ): bool {
            return $historyEntries->count() === 2
                && $historyEntries->first()?->id->equals($laterAlertHistoryEntry->id)
                && $historyEntries->last()?->id->equals($earlierAlertHistoryEntry->id);
        },
    );
});

test('show loads the user of the history entries', function (): void {
    $alert = Alert::factory()->create();
    AlertHistoryEntry::factory()
        ->markedDone()
        ->create(['alert_id' => $alert->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, $alert));

    $response->assertViewHas('historyEntries', static function (AlertHistoryEntryCollection $historyEntries): bool {
        return $historyEntries->sole()->relationLoaded('user');
    });
});

test('mark done marks the alert done by the signed in user', function (): void {
    $alert = Alert::factory()
        ->resolved()
        ->create();
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_MARK_DONE, $alert));

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::MARKED_DONE,
        'user_id' => $user->id,
    ]);
});

test('mark done sends the user back to the dashboard', function (): void {
    $alert = Alert::factory()
        ->resolved()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_MARK_DONE, $alert));

    $response->assertRedirect(route(RouteName::DASHBOARD));
});

test('mark done confirms the marking done to the signed in user', function (): void {
    $alert = Alert::factory()
        ->resolved()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_MARK_DONE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::MARKED_DONE);
});

test('mark done answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->resolved()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_MARK_DONE, $alert));

    $response->assertNoContent();
});

test('mark done does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->resolved()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_MARK_DONE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('mark done refuses an alert that is already done', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_MARK_DONE, $alert));

    $response->assertSessionHasErrors('alert');
});

test('mark done sends the user back to the alert page when the alert is already done', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_MARK_DONE, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('reopen reopens the alert by the signed in user', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_REOPEN, $alert));

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::REOPENED,
        'user_id' => $user->id,
    ]);
});

test('reopen sends the user back to the alert page', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_REOPEN, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('reopen confirms the reopening to the signed in user', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_REOPEN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::REOPENED);
});

test('reopen answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_REOPEN, $alert));

    $response->assertNoContent();
});

test('reopen does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_REOPEN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('reopen refuses an alert that is not done', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_REOPEN, $alert));

    $response->assertSessionHasErrors('alert');
});

test('mute mutes the alert by the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_MUTE, $alert));

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::MUTED,
        'user_id' => $user->id,
    ]);
});

test('mute sends the user back to the alert page', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_MUTE, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('mute confirms the muting to the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_MUTE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::MUTED);
});

test('mute answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_MUTE, $alert));

    $response->assertNoContent();
});

test('mute does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_MUTE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('mute refuses an alert that is already muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_MUTE, $alert));

    $response->assertSessionHasErrors('alert');
});

test('unmute unmutes the alert by the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_UNMUTE, $alert));

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::UNMUTED,
        'user_id' => $user->id,
    ]);
});

test('unmute sends the user back to the alert page', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_UNMUTE, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('unmute confirms the unmuting to the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_UNMUTE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::UNMUTED);
});

test('unmute answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_UNMUTE, $alert));

    $response->assertNoContent();
});

test('unmute does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_UNMUTE, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('unmute refuses an alert that is not muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_UNMUTE, $alert));

    $response->assertSessionHasErrors('alert');
});

test('assign assigns the alert to the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_ASSIGN, $alert));

    $this->assertDatabaseHas(Alert::class, [
        'id' => $alert->id,
        'assignee_id' => $user->id,
    ]);
});

test('assign sends the user back to the alert page', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_ASSIGN, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('assign confirms the assigning to the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_ASSIGN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::ASSIGNED);
});

test('assign answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_ASSIGN, $alert));

    $response->assertNoContent();
});

test('assign does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_ASSIGN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('assign refuses an alert that is done', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_ASSIGN, $alert));

    $response->assertSessionHasErrors('alert');
});

test('unassign unassigns the alert by the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_UNASSIGN, $alert));

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::UNASSIGNED,
        'user_id' => $user->id,
    ]);
});

test('unassign sends the user back to the alert page', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_UNASSIGN, $alert));

    $response->assertRedirect(route(RouteName::ALERT, $alert));
});

test('unassign confirms the unassigning to the signed in user', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::ALERT_UNASSIGN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBe(AlertHistoryEntryType::UNASSIGNED);
});

test('unassign answers a request for json with no content', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::ALERT_UNASSIGN, $alert));

    $response->assertNoContent();
});

test('unassign does not confirm a request for json', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->postJson(route(RouteName::ALERT_UNASSIGN, $alert));

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});

test('unassign refuses an alert that is not assigned', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::ALERT_UNASSIGN, $alert));

    $response->assertSessionHasErrors('alert');
});

test('index lists the alert history entries', function (): void {
    $alertHistoryEntry = AlertHistoryEntry::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntry): bool {
        return Assert::isInstanceOf($viewAlertHistoryEntries->sole(), AlertHistoryEntry::class)->is($alertHistoryEntry);
    });
});

test('index on an entry type contains only the entries of that type', function (): void {
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntry): bool {
        return Assert::isInstanceOf($viewAlertHistoryEntries->sole(), AlertHistoryEntry::class)->is($alertHistoryEntry);
    });
});

test('index on an alert type contains only the entries of the alerts of that type', function (): void {
    [$alertType, $otherAlertType] = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random(2)
        ->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create();
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $otherAlertType->identifier()]))
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::alertTypeRouteParameters($alertType)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntry): bool {
        return Assert::isInstanceOf($viewAlertHistoryEntries->sole(), AlertHistoryEntry::class)->is($alertHistoryEntry);
    });
});

test('index refuses an unknown entry type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, [AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER => fake()->word()]));

    $response->assertInvalid(AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER);
});

test('index refuses an unknown alert type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, [AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER => fake()->word()]));

    $response->assertInvalid(AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER);
});

test('index on an entry type keeps the entry type on the other pages', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntryType): bool {
        return $viewAlertHistoryEntries->url(2) === route(RouteName::ALERTS, [
            ...AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType),
            'page' => 2,
        ]);
    });
});

test('index on a site contains only the entries of the alerts of that site', function (): void {
    $site = Site::factory()->create();
    $siteAlert = Alert::factory()
        ->siteMissing()
        ->for($site, 'subject')
        ->create();
    $alertHistoryEntry = AlertHistoryEntry::factory()
        ->for($siteAlert)
        ->create();
    AlertHistoryEntry::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::siteRouteParameters($site)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntry): bool {
        return Assert::isInstanceOf($viewAlertHistoryEntries->sole(), AlertHistoryEntry::class)->is($alertHistoryEntry);
    });
});

test('index on a repository hands over the subject filter', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::repositoryRouteParameters($repository)));

    $response->assertViewHas('subjectFilter', static function (Filter $subjectFilter) use ($repository): bool {
        return $subjectFilter->options->sole()->queryParameters === AlertHistoryEntryFilter::repositoryRouteParameters($repository);
    });
});

test('index on a server hands over the subject filter', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::serverRouteParameters($server)));

    $response->assertViewHas('subjectFilter', static function (Filter $subjectFilter) use ($server): bool {
        return $subjectFilter->options->sole()->queryParameters === AlertHistoryEntryFilter::serverRouteParameters($server);
    });
});

test('index refuses a server and a site together', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, [
        ...AlertHistoryEntryFilter::serverRouteParameters(Server::factory()->create()),
        ...AlertHistoryEntryFilter::siteRouteParameters(Site::factory()->create()),
    ]));

    $response->assertInvalid(AlertHistoryEntryFilter::SERVER_PARAMETER);
});

test('index without a subject hands over no subject filter', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS));

    $response->assertViewHas('subjectFilter', static function (?Filter $subjectFilter): bool {
        return $subjectFilter === null;
    });
});

test('index refuses a site that does not exist', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, [AlertHistoryEntryFilter::SITE_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(AlertHistoryEntryFilter::SITE_PARAMETER);
});

test('index refuses a site and a repository together', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, [
        ...AlertHistoryEntryFilter::siteRouteParameters(Site::factory()->create()),
        ...AlertHistoryEntryFilter::repositoryRouteParameters(Repository::factory()->create()),
    ]));

    $response->assertInvalid(AlertHistoryEntryFilter::SITE_PARAMETER);
});

test('show links the details to their live url', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, $alert));

    $response->assertViewHas('detailsLiveUrl', route(RouteName::LIVE_ALERT_DETAILS, $alert));
});

test('show links the history to its live url', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, $alert));

    $response->assertViewHas('historyLiveUrl', route(RouteName::LIVE_ALERT_HISTORY, $alert));
});

test('details renders the alert details', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_DETAILS, Alert::factory()->create()));

    $response->assertViewIs('compass::components.alert-details');
});

test('details contains the alert', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_DETAILS, $alert));

    $response->assertViewHas('alert', static function (Alert $viewAlert) use ($alert): bool {
        return $viewAlert->is($alert);
    });
});

test('details links the details to their live url', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_DETAILS, $alert));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_ALERT_DETAILS, $alert));
});

test('history renders the alert history', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_HISTORY, Alert::factory()->create()));

    $response->assertViewIs('compass::components.alert-history');
});

test('history contains the history entries of the alert', function (): void {
    $alertHistoryEntry = AlertHistoryEntry::factory()->create();
    AlertHistoryEntry::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_HISTORY, $alertHistoryEntry->alert));

    $response->assertViewHas('historyEntries', static function (AlertHistoryEntryCollection $historyEntries) use ($alertHistoryEntry): bool {
        return $historyEntries->sole()->is($alertHistoryEntry);
    });
});

test('history links the history to its live url', function (): void {
    $alert = Alert::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_HISTORY, $alert));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_ALERT_HISTORY, $alert));
});

test('index links the recent alerts to their live url with the filter', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas(
        'recentAlertsLiveUrl',
        route(RouteName::LIVE_RECENT_ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)),
    );
});

test('recent renders the recent alerts', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RECENT_ALERTS));

    $response->assertViewIs('compass::components.recent-alerts');
});

test('recent on an entry type contains only the entries of that type', function (): void {
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RECENT_ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntry): bool {
        return Assert::isInstanceOf($viewAlertHistoryEntries->sole(), AlertHistoryEntry::class)->is($alertHistoryEntry);
    });
});

test('recent links its other pages to the alerts page with the filter', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RECENT_ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas('alertHistoryEntries', static function (LengthAwarePaginator $viewAlertHistoryEntries) use ($alertHistoryEntryType): bool {
        return $viewAlertHistoryEntries->url(2) === route(RouteName::ALERTS, [
            ...AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType),
            'page' => 2,
        ]);
    });
});

test('recent links the recent alerts to their live url with the filter', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RECENT_ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)));

    $response->assertViewHas(
        'liveUrl',
        route(RouteName::LIVE_RECENT_ALERTS, AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType)),
    );
});

test('recent refuses an unknown entry type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_RECENT_ALERTS, [AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER => fake()->word()]));

    $response->assertInvalid(AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER);
});

test('row renders the alert action row', function (): void {
    $alertRowTarget = Assert::isInstanceOf(fake()->randomElement(AlertRowTarget::cases()), AlertRowTarget::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, [
        Alert::factory()->create(),
        AlertRowRequest::TARGET_PARAMETER => $alertRowTarget->value,
    ]));

    $response->assertViewIs('compass::components.alert-action-row');
});

test('row contains the alert', function (): void {
    $alert = Alert::factory()->create();
    $alertRowTarget = Assert::isInstanceOf(fake()->randomElement(AlertRowTarget::cases()), AlertRowTarget::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, [
        $alert,
        AlertRowRequest::TARGET_PARAMETER => $alertRowTarget->value,
    ]));

    $response->assertViewHas('alert', static function (Alert $viewAlert) use ($alert): bool {
        return $viewAlert->is($alert);
    });
});

test('row loads the assignee of the alert', function (): void {
    $alert = Alert::factory()
        ->for(User::factory(), 'assignee')
        ->create();
    $alertRowTarget = Assert::isInstanceOf(fake()->randomElement(AlertRowTarget::cases()), AlertRowTarget::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, [
        $alert,
        AlertRowRequest::TARGET_PARAMETER => $alertRowTarget->value,
    ]));

    $response->assertViewHas('alert', static function (Alert $viewAlert): bool {
        return $viewAlert->relationLoaded('assignee');
    });
});

test('row hands over the target of the url', function (): void {
    $alertRowTarget = Assert::isInstanceOf(fake()->randomElement(AlertRowTarget::cases()), AlertRowTarget::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, [
        Alert::factory()->create(),
        AlertRowRequest::TARGET_PARAMETER => $alertRowTarget->value,
    ]));

    $response->assertViewHas('alertRowTarget', $alertRowTarget);
});

test('row rejects an unknown target', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, [
        Alert::factory()->create(),
        AlertRowRequest::TARGET_PARAMETER => fake()->uuid(),
    ]));

    $response->assertInvalid(AlertRowRequest::TARGET_PARAMETER);
});

test('row rejects a missing target', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_ALERT_ROW, Alert::factory()->create()));

    $response->assertInvalid(AlertRowRequest::TARGET_PARAMETER);
});
