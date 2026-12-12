<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertReason;

test('equals is true for a reason with the same key and value', function (): void {
    $translationKey = fake()->word();
    $value = fake()->word();
    $alertReason = new AlertReason($translationKey, $value);

    $isEqual = $alertReason->equals(new AlertReason($translationKey, $value));

    expect($isEqual)
        ->toBeTrue();
});

test('equals is false for a reason with another key', function (): void {
    $value = fake()->word();
    $alertReason = new AlertReason(fake()->unique()->word(), $value);

    $isEqual = $alertReason->equals(new AlertReason(fake()->unique()->word(), $value));

    expect($isEqual)
        ->toBeFalse();
});

test('equals is false for a reason with another value', function (): void {
    $translationKey = fake()->word();
    $alertReason = new AlertReason($translationKey, fake()->unique()->word());

    $isEqual = $alertReason->equals(new AlertReason($translationKey, fake()->unique()->word()));

    expect($isEqual)
        ->toBeFalse();
});
