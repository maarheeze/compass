<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Authentication\ForcedSignOut;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('sign out gives the user a new remember token', function (): void {
    $user = User::factory()->create();
    $rememberToken = $user->remember_token;

    $forcedSignOut = $this->application()->make(ForcedSignOut::class);
    $forcedSignOut->signOut($user);

    $this->assertDatabaseMissing(User::class, [
        'id' => $user->id,
        'remember_token' => $rememberToken,
    ]);
});

test('sign out records when the user was signed out', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $user = User::factory()->create();

    $forcedSignOut = $this->application()->make(ForcedSignOut::class);
    $forcedSignOut->signOut($user);

    $this->assertDatabaseHas(User::class, [
        'id' => $user->id,
        'signed_out_at' => $now,
    ]);
});
