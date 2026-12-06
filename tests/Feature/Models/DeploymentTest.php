<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Deployment;

test('time is the end of the deployment once it has ended', function (): void {
    $deployment = Deployment::factory()->make([
        'started_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
        'ended_at' => fake()->dateTimeBetween('-1 month'),
    ]);

    $time = $deployment->time();

    expect($time)
        ->toEqual($deployment->ended_at);
});

test('time is the start of the deployment while it has not ended', function (): void {
    $deployment = Deployment::factory()->make([
        'started_at' => fake()->dateTimeBetween('-1 month'),
        'ended_at' => null,
    ]);

    $time = $deployment->time();

    expect($time)
        ->toEqual($deployment->started_at);
});
