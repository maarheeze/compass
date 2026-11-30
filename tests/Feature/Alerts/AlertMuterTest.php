<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertMuter;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('can mute is true for an alert that is not done and not muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $canMute = $alertMuter->canMute($alert);

    expect($canMute)
        ->toBeTrue();
});

test('can mute is false for a done alert', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $canMute = $alertMuter->canMute($alert);

    expect($canMute)
        ->toBeFalse();
});

test('can mute is false for a muted alert', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $canMute = $alertMuter->canMute($alert);

    expect($canMute)
        ->toBeFalse();
});

test('can unmute is true for a muted alert', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $canUnmute = $alertMuter->canUnmute($alert);

    expect($canUnmute)
        ->toBeTrue();
});

test('can unmute is false for an alert that is not muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $canUnmute = $alertMuter->canUnmute($alert);

    expect($canUnmute)
        ->toBeFalse();
});

test('mute mutes the alert', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->mute($alert, User::factory()->create());

    $this->assertDatabaseHas(Alert::class, [
        'id' => $alert->id,
        'is_muted' => true,
    ]);
});

test('mute writes a muted history entry with the user', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $alert = Alert::factory()
        ->active()
        ->create();
    $user = User::factory()->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->mute($alert, $user);

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::MUTED,
        'occurred_at' => $now,
        'user_id' => $user->id,
    ]);
});

test('mute refuses a done alert', function (): void {
    $alert = Alert::factory()
        ->done()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->mute($alert, User::factory()->create());
})->throws(ModelNotFoundException::class);

test('mute refuses a muted alert', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->mute($alert, User::factory()->create());
})->throws(ModelNotFoundException::class);

test('unmute unmutes the alert', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->unmute($alert, User::factory()->create());

    $this->assertDatabaseHas(Alert::class, [
        'id' => $alert->id,
        'is_muted' => false,
    ]);
});

test('unmute writes an unmuted history entry with the user', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->create();
    $user = User::factory()->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->unmute($alert, $user);

    $this->assertDatabaseHas(AlertHistoryEntry::class, [
        'alert_id' => $alert->id,
        'type' => AlertHistoryEntryType::UNMUTED,
        'occurred_at' => $now,
        'user_id' => $user->id,
    ]);
});

test('unmute refuses an alert that is not muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->unmute($alert, User::factory()->create());
})->throws(ModelNotFoundException::class);

test('muted is the alert muted', function (): void {
    $alert = Alert::factory()->create(['is_muted' => false]);

    $alertMuter = $this->application()->make(AlertMuter::class);
    $mutedAlert = $alertMuter->muted($alert);

    expect($mutedAlert->is_muted)
        ->toBeTrue();
});

test('muted leaves the given alert unmuted', function (): void {
    $alert = Alert::factory()->create(['is_muted' => false]);

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->muted($alert);

    expect($alert->is_muted)
        ->toBeFalse();
});

test('unmuted is the alert unmuted', function (): void {
    $alert = Alert::factory()->create(['is_muted' => true]);

    $alertMuter = $this->application()->make(AlertMuter::class);
    $unmutedAlert = $alertMuter->unmuted($alert);

    expect($unmutedAlert->is_muted)
        ->toBeFalse();
});

test('unmuted leaves the given alert muted', function (): void {
    $alert = Alert::factory()->create(['is_muted' => true]);

    $alertMuter = $this->application()->make(AlertMuter::class);
    $alertMuter->unmuted($alert);

    expect($alert->is_muted)
        ->toBeTrue();
});
