<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Casts\AlertReasonCast;

test('get turns the stored key and value into the reason', function (): void {
    $reasonKey = fake()->word();
    $reasonValue = fake()->word();

    $alertReasonCast = new AlertReasonCast();
    $alertReason = $alertReasonCast->get(new Alert(), 'reason', null, [
        'reason_key' => $reasonKey,
        'reason_value' => $reasonValue,
    ]);

    expect($alertReason?->translationKey)
        ->toBe($reasonKey)
        ->and($alertReason?->value)
        ->toBe($reasonValue);
});

test('get gives no reason without a stored key', function (): void {
    $alertReasonCast = new AlertReasonCast();
    $alertReason = $alertReasonCast->get(new Alert(), 'reason', null, [
        'reason_key' => null,
        'reason_value' => null,
    ]);

    expect($alertReason)
        ->toBeNull();
});

test('set turns the reason into its key and value', function (): void {
    $alertReason = new AlertReason(fake()->word(), fake()->word());

    $alertReasonCast = new AlertReasonCast();
    $storedReason = $alertReasonCast->set(new Alert(), 'reason', $alertReason, []);

    expect($storedReason)
        ->toBe([
            'reason_key' => $alertReason->translationKey,
            'reason_value' => $alertReason->value,
        ]);
});

test('set turns no reason into no key and no value', function (): void {
    $alertReasonCast = new AlertReasonCast();
    $storedReason = $alertReasonCast->set(new Alert(), 'reason', null, []);

    expect($storedReason)
        ->toBe([
            'reason_key' => null,
            'reason_value' => null,
        ]);
});
