<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertCheckStateClassifier;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Models\AlertCheck;

test('failing is the checks that fail', function (): void {
    $failingAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::ACTIVE]);
    $failingAlertCheck->alert_is_muted = false;
    $mutedAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::ACTIVE]);
    $mutedAlertCheck->alert_is_muted = true;
    $okAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::RESOLVED]);
    $alertChecks = new AlertCheckCollection([$failingAlertCheck, $mutedAlertCheck, $okAlertCheck]);

    $failingAlertChecks = $alertChecks->failing($this->application()->make(AlertCheckStateClassifier::class));

    expect($failingAlertChecks->sole())
        ->toBe($failingAlertCheck);
});

test('not failing is the checks that are muted or ok', function (): void {
    $failingAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::ACTIVE]);
    $failingAlertCheck->alert_is_muted = false;
    $mutedAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::ACTIVE]);
    $mutedAlertCheck->alert_is_muted = true;
    $okAlertCheck = AlertCheck::factory()->make(['condition' => ConditionState::RESOLVED]);
    $alertChecks = new AlertCheckCollection([$failingAlertCheck, $mutedAlertCheck, $okAlertCheck]);

    $notFailingAlertChecks = $alertChecks->notFailing($this->application()->make(AlertCheckStateClassifier::class));

    expect($notFailingAlertChecks->values()->all())
        ->toBe([$mutedAlertCheck, $okAlertCheck]);
});
