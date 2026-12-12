<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertAction;
use Maarheeze\Compass\Alerts\AlertActionClassifier;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Models\Alert;

test('classify is open for an active condition without a stored alert', function (): void {
    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::ACTIVE, null, null);

    expect($alertAction)
        ->toBe(AlertAction::OPEN);
});

test('classify is nothing for an active condition with an active alert', function (): void {
    $storedAlert = Alert::factory()
        ->active()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::ACTIVE, null, $storedAlert);

    expect($alertAction)
        ->toBeNull();
});

test('classify is resolve for a resolved condition with an active alert', function (): void {
    $storedAlert = Alert::factory()
        ->active()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::RESOLVED, null, $storedAlert);

    expect($alertAction)
        ->toBe(AlertAction::RESOLVE);
});

test('classify is nothing for a resolved condition without a stored alert', function (): void {
    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::RESOLVED, null, null);

    expect($alertAction)
        ->toBeNull();
});

test('classify is nothing for a resolved condition with a resolved alert', function (): void {
    $storedAlert = Alert::factory()
        ->resolved()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::RESOLVED, null, $storedAlert);

    expect($alertAction)
        ->toBeNull();
});

test('classify is recur for an active condition with a resolved alert', function (): void {
    $storedAlert = Alert::factory()
        ->resolved()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::ACTIVE, null, $storedAlert);

    expect($alertAction)
        ->toBe(AlertAction::RECUR);
});

test('classify is nothing for a not applicable condition without a stored alert', function (): void {
    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::NOT_APPLICABLE, null, null);

    expect($alertAction)
        ->toBeNull();
});

test('classify is resolve for a not applicable condition with an active alert', function (): void {
    $storedAlert = Alert::factory()
        ->active()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::NOT_APPLICABLE, null, $storedAlert);

    expect($alertAction)
        ->toBe(AlertAction::RESOLVE);
});

test('classify is nothing for a not applicable condition with a resolved alert', function (): void {
    $storedAlert = Alert::factory()
        ->resolved()
        ->make();

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::NOT_APPLICABLE, null, $storedAlert);

    expect($alertAction)
        ->toBeNull();
});

test('classify is change reason for an active condition with an active alert of another reason', function (): void {
    $storedAlert = Alert::factory()
        ->active()
        ->make(['reason' => new AlertReason(fake()->unique()->word(), fake()->word())]);
    $observedReason = new AlertReason(fake()->unique()->word(), fake()->word());

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::ACTIVE, $observedReason, $storedAlert);

    expect($alertAction)
        ->toBe(AlertAction::CHANGE_REASON);
});

test('classify is nothing for an active condition with an active alert of the same reason', function (): void {
    $translationKey = fake()->word();
    $value = fake()->word();
    $storedAlert = Alert::factory()
        ->active()
        ->make(['reason' => new AlertReason($translationKey, $value)]);

    $alertActionClassifier = $this->application()->make(AlertActionClassifier::class);
    $alertAction = $alertActionClassifier->classify(ConditionState::ACTIVE, new AlertReason($translationKey, $value), $storedAlert);

    expect($alertAction)
        ->toBeNull();
});
