<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Alerts\AlertConfirmation;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Collections\RunCollection;
use Maarheeze\Compass\Collector\RunStatus;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\View\Composers\ToastStackComposer;
use Webmozart\Assert\Assert;

test('confirmed entry type is the history entry type of the alert confirmation', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $this->application()
        ->make(AlertConfirmation::class)
        ->flash($alertHistoryEntryType);

    $toastStackComposer = $this->application()->make(ToastStackComposer::class);
    $toastStackView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.toast-stack');
    $toastStackComposer->compose($toastStackView);

    expect($toastStackView->getData()['confirmedEntryType'])
        ->toBe($alertHistoryEntryType);
});

test('running runs are the runs whose status is running', function (): void {
    $runningRun = Run::factory()->create(['status' => RunStatus::RUNNING]);

    $toastStackComposer = $this->application()->make(ToastStackComposer::class);
    $toastStackView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.toast-stack');
    $toastStackComposer->compose($toastStackView);

    $runningRuns = Assert::isInstanceOf($toastStackView->getData()['runningRuns'], RunCollection::class);
    expect($runningRuns->sole()->is($runningRun))
        ->toBeTrue();
});
