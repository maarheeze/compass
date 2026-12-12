<?php

declare(strict_types=1);

use Illuminate\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Collector\SiteProcesses\QueueWorkerState;
use Maarheeze\Compass\View\Components\AlertReasonLabel;

test('label is the translated reason', function (): void {
    $alertReasonLabel = $this->application()->make(AlertReasonLabel::class, [
        'alertReason' => new AlertReason(QueueWorkerState::FAILING->labelKey(), null),
    ]);

    expect($alertReasonLabel->label)
        ->toBe('Failing');
});

test('label is the translated reason with its value', function (): void {
    $value = fake()->word();
    $this->application()
        ->make(Translator::class)
        ->addLines(['alert-reason.monitor' => 'Monitor :value'], 'en', 'compass');

    $alertReasonLabel = $this->application()->make(AlertReasonLabel::class, [
        'alertReason' => new AlertReason('compass::alert-reason.monitor', $value),
    ]);

    expect($alertReasonLabel->label)
        ->toBe(sprintf('Monitor %s', $value));
});

test('render is the alert reason label view', function (): void {
    $alertReasonLabel = $this->application()->make(AlertReasonLabel::class, [
        'alertReason' => new AlertReason(QueueWorkerState::FAILING->labelKey(), null),
    ]);

    expect($alertReasonLabel->render()->name())
        ->toBe('compass::components.alert-reason-label');
});
