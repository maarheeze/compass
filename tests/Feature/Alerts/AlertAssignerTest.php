<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Maarheeze\Compass\Alerts\AlertAssigner;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('can assign to me is true for an alert without an assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canAssignToMe = $alertAssigner->canAssignToMe($alert, User::factory()->create());

    expect($canAssignToMe)
        ->toBeTrue();
});

test('can assign to me is true for an alert assigned to someone else', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canAssignToMe = $alertAssigner->canAssignToMe($alert, User::factory()->create());

    expect($canAssignToMe)
        ->toBeTrue();
});

test('can assign to me is false for a done alert', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canAssignToMe = $alertAssigner->canAssignToMe($alert, User::factory()->create());

    expect($canAssignToMe)
        ->toBeFalse();
});

test('can assign to me is false for an alert assigned to the user', function (): void {
    $user = User::factory()->create();
    $alert = Alert::factory()
        ->active()
        ->for($user, 'assignee')
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canAssignToMe = $alertAssigner->canAssignToMe($alert, $user);

    expect($canAssignToMe)
        ->toBeFalse();
});

test('can unassign is true for an alert with an assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canUnassign = $alertAssigner->canUnassign($alert);

    expect($canUnassign)
        ->toBeTrue();
});

test('can unassign is false for an alert without an assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $canUnassign = $alertAssigner->canUnassign($alert);

    expect($canUnassign)
        ->toBeFalse();
});

test('assign to me makes the user the assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();
    $user = User::factory()->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->assignToMe($alert, $user);

    $this->assertDatabaseHas(Alert::class, [
        'id' => $alert->id,
        'assignee_id' => $user->id,
    ]);
});

test('assign to me writes an assigned history entry with the user', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $alert = Alert::factory()
        ->active()
        ->create();
    $user = User::factory()->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->assignToMe($alert, $user);

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::ASSIGNED,
        'occurred_at' => $now,
        'user_id' => $user->id,
    ]);
});

test('assign to me refuses a done alert', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->assignToMe($alert, User::factory()->create());
})->throws(ModelNotFoundException::class);

test('assign to me refuses an alert assigned to the user', function (): void {
    $user = User::factory()->create();
    $alert = Alert::factory()
        ->active()
        ->for($user, 'assignee')
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->assignToMe($alert, $user);
})->throws(ModelNotFoundException::class);

test('unassign clears the assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->unassign($alert, User::factory()->create());

    $this->assertDatabaseHas(Alert::class, [
        'id' => $alert->id,
        'assignee_id' => null,
    ]);
});

test('unassign writes an unassigned history entry with the user', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $alert = Alert::factory()
        ->active()
        ->for(User::factory(), 'assignee')
        ->create();
    $user = User::factory()->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->unassign($alert, $user);

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::UNASSIGNED,
        'occurred_at' => $now,
        'user_id' => $user->id,
    ]);
});

test('unassign refuses an alert without an assignee', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create(['assignee_id' => null]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->unassign($alert, User::factory()->create());
})->throws(ModelNotFoundException::class);

test('assigned to me is the alert with the user as its assignee', function (): void {
    $alert = Alert::factory()->create(['assignee_id' => null]);
    $user = User::factory()->create();

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $assignedAlert = $alertAssigner->assignedToMe($alert, $user);

    expect($assignedAlert->assignee)
        ->toBe($user)
        ->and($assignedAlert->assignee_id)
        ->toEqual($user->id);
});

test('assigned to me leaves the given alert unassigned', function (): void {
    $alert = Alert::factory()->create(['assignee_id' => null]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->assignedToMe($alert, User::factory()->create());

    expect($alert->assignee_id)
        ->toBeNull();
});

test('unassigned is the alert without an assignee', function (): void {
    $alert = Alert::factory()->create(['assignee_id' => User::factory()]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $unassignedAlert = $alertAssigner->unassigned($alert);

    expect($unassignedAlert->assignee)
        ->toBeNull()
        ->and($unassignedAlert->assignee_id)
        ->toBeNull();
});

test('unassigned leaves the given alert assigned', function (): void {
    $user = User::factory()->create();
    $alert = Alert::factory()->create(['assignee_id' => $user->id]);

    $alertAssigner = $this->application()->make(AlertAssigner::class);
    $alertAssigner->unassigned($alert);

    expect($alert->assignee_id)
        ->toEqual($user->id);
});
