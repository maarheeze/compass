<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMembership;
use Maarheeze\Compass\Models\User;
use Symfony\Component\HttpFoundation\Response;

test('handle signs out a user who is no longer an active member', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_NOT_FOUND)]);
    $user = User::factory()->create();

    $checkMembership = new CheckMembership($user);
    $this->application()->call([$checkMembership, 'handle']);

    $this->assertDatabaseMissing(User::class, [
        'id' => $user->id,
        'signed_out_at' => null,
    ]);
});

test('handle leaves an active member signed in', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);
    $user = User::factory()->create();

    $checkMembership = new CheckMembership($user);
    $this->application()->call([$checkMembership, 'handle']);

    $this->assertDatabaseHas(User::class, [
        'id' => $user->id,
        'signed_out_at' => null,
    ]);
});

test('handle fails collecting when github does not answer the membership', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_INTERNAL_SERVER_ERROR)]);

    $checkMembership = new CheckMembership(User::factory()->create());
    $this->application()->call([$checkMembership, 'handle']);
})->throws(CollectingFailed::class);

test('handle leaves a user signed in when github does not answer the membership', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_INTERNAL_SERVER_ERROR)]);
    $user = User::factory()->create();

    $checkMembership = new CheckMembership($user);

    expect(function () use ($checkMembership): void {
        $this->application()->call([$checkMembership, 'handle']);
    })
        ->toThrow(CollectingFailed::class);
    $this->assertDatabaseHas(User::class, [
        'id' => $user->id,
        'signed_out_at' => null,
    ]);
});

test('lock key is the id of the user', function (): void {
    $user = User::factory()->create();

    $checkMembership = new CheckMembership($user);

    expect($checkMembership->lockKey())
        ->toBe($user->id->toString());
});
