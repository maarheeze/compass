<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Http\AlertSubjectUrl;
use Maarheeze\Compass\Http\Requests\AlertRowRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\View\AlertRowTarget;
use Maarheeze\Compass\View\Components\AlertRow;
use Webmozart\Assert\Assert;

test('render renders the alert row view', function (): void {
    $alert = Alert::factory()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);

    expect($alertRow->render()->name())
        ->toBe('compass::components.alert-row');
});

test('live url is the row url of the alert for its target', function (): void {
    $alert = Alert::factory()->create();
    $alertRowTarget = Assert::isInstanceOf(fake()->randomElement(AlertRowTarget::cases()), AlertRowTarget::class);

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => $alertRowTarget,
    ]);

    expect($alertRow->liveUrl)
        ->toBe(route(RouteName::LIVE_ALERT_ROW, [$alert, AlertRowRequest::TARGET_PARAMETER => $alertRowTarget->value]));
});

test('url is the compass page of the alert for a row that opens the alert', function (): void {
    $alert = Alert::factory()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => AlertRowTarget::ALERT,
    ]);

    expect($alertRow->url)
        ->toBe(route(RouteName::ALERT, $alert));
});

test('url is the subject page of the alert for a row that opens the subject', function (): void {
    $alert = Alert::factory()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => AlertRowTarget::SUBJECT,
    ]);

    expect($alertRow->url)
        ->toBe($this->application()
            ->make(AlertSubjectUrl::class)
            ->subjectPageUrl($alert->subject));
});

test('state since is when an active alert opened', function (): void {
    $alert = Alert::factory()->active()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);

    expect($alertRow->stateSince()->toIso8601String())
        ->toBe($alert->created_at->toIso8601String());
});

test('state since is when a not applicable alert opened', function (): void {
    $alert = Alert::factory()->active()->create(['condition' => ConditionState::NOT_APPLICABLE]);

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);

    expect($alertRow->stateSince()->toIso8601String())
        ->toBe($alert->created_at->toIso8601String());
});

test('state since is when a resolved alert resolved', function (): void {
    $alert = Alert::factory()->resolved()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);

    expect($alertRow->stateSince()->toIso8601String())
        ->toBe($alert->resolved_at?->toIso8601String());
});

test('state since is when a done alert was marked done', function (): void {
    $alert = Alert::factory()->done()->create();

    $alertRow = $this->application()->make(AlertRow::class, [
        'alert' => $alert,
        'alertRowTarget' => fake()->randomElement(AlertRowTarget::cases()),
    ]);

    expect($alertRow->stateSince()->toIso8601String())
        ->toBe($alert->done_at?->toIso8601String());
});
