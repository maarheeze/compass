<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertStatus;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\AlertRowTarget;
use Maarheeze\Compass\View\Components\AlertRowActions;

test('assigned to me is the alert assigned to the signed in user', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);
    $alert = Alert::factory()->create(['assignee_id' => null]);

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $assignedAlert = $alertRowActions->assignedToMe();

    expect($assignedAlert->assignee_id)
        ->toEqual($user->id);
});

test('unassigned is the alert without an assignee', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $alert = Alert::factory()->create(['assignee_id' => User::factory()]);

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $unassignedAlert = $alertRowActions->unassigned();

    expect($unassignedAlert->assignee_id)
        ->toBeNull();
});

test('muted is the alert muted', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $alert = Alert::factory()->create(['is_muted' => false]);

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $mutedAlert = $alertRowActions->muted();

    expect($mutedAlert->is_muted)
        ->toBeTrue();
});

test('unmuted is the alert unmuted', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $alert = Alert::factory()->create(['is_muted' => true]);

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $unmutedAlert = $alertRowActions->unmuted();

    expect($unmutedAlert->is_muted)
        ->toBeFalse();
});

test('marked done is the alert done', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $alert = Alert::factory()
        ->active()
        ->create();

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $doneAlert = $alertRowActions->markedDone();

    expect($doneAlert->status)
        ->toBe(AlertStatus::DONE);
});

test('reopened is the alert open again', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $alert = Alert::factory()
        ->done()
        ->create();

    $alertRowActions = $this->application()->make(AlertRowActions::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);
    $reopenedAlert = $alertRowActions->reopened();

    expect($reopenedAlert->status)
        ->toBe(AlertStatus::OPEN);
});
