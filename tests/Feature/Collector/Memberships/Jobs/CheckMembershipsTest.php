<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMembership;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMemberships;
use Maarheeze\Compass\Models\User;

test('handle adds the membership check of every user to its batch', function (): void {
    $users = User::factory()
        ->count(fake()->numberBetween(1, 5))
        ->create();

    [$checkMemberships, $batchFake] = new CheckMemberships()->withFakeBatch();
    $this->app->call([$checkMemberships, 'handle']);

    $checkedUserIds = array_map(
        static function (CheckMembership $checkMembership): string {
            return $checkMembership->user->id->toString();
        },
        $batchFake->added,
    );

    expect($checkedUserIds)
        ->toEqualCanonicalizing($users->map(static function (User $user): string {
            return $user->id->toString();
        })->all());
});

test('handle adds nothing without users', function (): void {
    [$checkMemberships, $batchFake] = new CheckMemberships()->withFakeBatch();
    $this->app->call([$checkMemberships, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});
