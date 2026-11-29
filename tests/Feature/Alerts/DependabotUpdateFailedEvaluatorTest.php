<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\DependabotUpdateFailedEvaluator;
use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\WorkflowRuns\CollectedWorkflowRun;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunOutcome;
use Maarheeze\Compass\Models\Repository;

test('condition observation is active for a failed run of the dependabot workflow', function (): void {
    $repository = Repository::factory()->create();
    $failedWorkflowRuns = new CollectedWorkflowRunCollection([
        new CollectedWorkflowRun(
            'dynamic/dependabot/dependabot-updates',
            fake()->randomElement(WorkflowRunOutcome::cases()),
            CarbonImmutable::parse(fake()->iso8601()),
            fake()->url(),
        ),
    ]);

    $dependabotUpdateFailedEvaluator = $this->app->make(DependabotUpdateFailedEvaluator::class);
    $conditionObservation = $dependabotUpdateFailedEvaluator->conditionObservation($repository, $failedWorkflowRuns);

    expect($conditionObservation)
        ->alertType
        ->toBeInstanceOf(DependabotUpdateFailed::class)
        ->subject
        ->toBe($repository)
        ->condition
        ->toBe(ConditionState::ACTIVE);
});

test('condition observation is null for failed runs of other workflows only', function (): void {
    $failedWorkflowRuns = new CollectedWorkflowRunCollection([
        new CollectedWorkflowRun(
            sprintf('.github/workflows/%s.yml', fake()->slug()),
            fake()->randomElement(WorkflowRunOutcome::cases()),
            CarbonImmutable::parse(fake()->iso8601()),
            fake()->url(),
        ),
    ]);

    $dependabotUpdateFailedEvaluator = $this->app->make(DependabotUpdateFailedEvaluator::class);
    $conditionObservation = $dependabotUpdateFailedEvaluator->conditionObservation(
        Repository::factory()->create(),
        $failedWorkflowRuns,
    );

    expect($conditionObservation)
        ->toBeNull();
});
