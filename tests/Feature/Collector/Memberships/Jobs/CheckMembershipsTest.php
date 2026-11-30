<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMembership;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMemberships;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

test('handle adds the membership check of every user to its batch', function (): void {
    $users = User::factory()
        ->count(fake()->numberBetween(1, 5))
        ->create();

    [$checkMemberships, $batchFake] = new CheckMemberships()->withFakeBatch();
    $this->application()->call([$checkMemberships, 'handle']);

    $checkedUserIds = array_map(
        static function (mixed $checkMembership): string {
            return Assert::isInstanceOf($checkMembership, CheckMembership::class)->user->id->toString();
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
    $this->application()->call([$checkMemberships, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('lock key is the memberships task', function (): void {
    $checkMemberships = new CheckMemberships();

    expect($checkMemberships->lockKey())
        ->toBe(TaskType::MEMBERSHIPS->value);
});
