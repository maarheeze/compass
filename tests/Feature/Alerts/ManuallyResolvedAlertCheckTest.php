<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\ManuallyResolvedAlertCheck;
use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Alerts\Types\RepositoryMissing;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;

test('record resolved makes the check of an alert that does not resolve automatically pass', function (): void {
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->create();
    $alertCheck = AlertCheck::factory()
        ->for($alert->subject, 'subject')
        ->create([
            'alert_type_identifier' => new DependabotUpdateFailed()->identifier(),
            'condition' => ConditionState::ACTIVE,
        ]);

    $manuallyResolvedAlertCheck = $this->application()->make(ManuallyResolvedAlertCheck::class);
    $manuallyResolvedAlertCheck->recordResolved($alert);

    $this->assertDatabaseHas(AlertCheck::class, [
        'id' => $alertCheck->id,
        'condition' => ConditionState::RESOLVED,
    ]);
});

test('record active makes the check of an alert that does not resolve automatically fail', function (): void {
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->create();
    $alertCheck = AlertCheck::factory()
        ->for($alert->subject, 'subject')
        ->create([
            'alert_type_identifier' => new DependabotUpdateFailed()->identifier(),
            'condition' => ConditionState::RESOLVED,
        ]);

    $manuallyResolvedAlertCheck = $this->application()->make(ManuallyResolvedAlertCheck::class);
    $manuallyResolvedAlertCheck->recordActive($alert);

    $this->assertDatabaseHas(AlertCheck::class, [
        'id' => $alertCheck->id,
        'condition' => ConditionState::ACTIVE,
    ]);
});

test('record resolved leaves the check of an alert that resolves automatically to its observations', function (): void {
    $alert = Alert::factory()
        ->repositoryMissing()
        ->create();
    $alertCheck = AlertCheck::factory()
        ->for($alert->subject, 'subject')
        ->create([
            'alert_type_identifier' => new RepositoryMissing()->identifier(),
            'condition' => ConditionState::ACTIVE,
        ]);

    $manuallyResolvedAlertCheck = $this->application()->make(ManuallyResolvedAlertCheck::class);
    $manuallyResolvedAlertCheck->recordResolved($alert);

    $this->assertDatabaseHas(AlertCheck::class, [
        'id' => $alertCheck->id,
        'condition' => ConditionState::ACTIVE,
    ]);
});

test('record resolved leaves the checks of other alert types of the subject alone', function (): void {
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->create();
    $otherAlertCheck = AlertCheck::factory()
        ->for($alert->subject, 'subject')
        ->create([
            'alert_type_identifier' => new RepositoryMissing()->identifier(),
            'condition' => ConditionState::ACTIVE,
        ]);

    $manuallyResolvedAlertCheck = $this->application()->make(ManuallyResolvedAlertCheck::class);
    $manuallyResolvedAlertCheck->recordResolved($alert);

    $this->assertDatabaseHas(AlertCheck::class, [
        'id' => $otherAlertCheck->id,
        'condition' => ConditionState::ACTIVE,
    ]);
});
