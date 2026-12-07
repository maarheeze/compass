<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\View\AlertRowTarget;
use Maarheeze\Compass\View\Components\SubjectAlertTable;

test('alert row target opens the alert', function (): void {
    $subjectAlertTable = $this->application()->make(SubjectAlertTable::class, ['alerts' => new AlertCollection()]);

    expect($subjectAlertTable->alertRowTarget)
        ->toBe(AlertRowTarget::ALERT);
});

test('render renders the subject alert table view', function (): void {
    $subjectAlertTable = $this->application()->make(SubjectAlertTable::class, ['alerts' => new AlertCollection()]);

    expect($subjectAlertTable->render()->name())
        ->toBe('compass::components.subject-alert-table');
});
