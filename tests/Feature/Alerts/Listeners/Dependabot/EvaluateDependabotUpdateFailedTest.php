<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotUpdateFailed;
use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\Events\WorkflowRunsFailed;
use Maarheeze\Compass\Collector\WorkflowRuns\CollectedWorkflowRun;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunOutcome;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

test('handle observes a repository with a failed dependabot run', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create();
    $failedWorkflowRuns = new CollectedWorkflowRunCollection([
        new CollectedWorkflowRun(
            'dynamic/dependabot/dependabot-updates',
            Assert::isInstanceOf(fake()->randomElement(WorkflowRunOutcome::cases()), WorkflowRunOutcome::class),
            CarbonImmutable::parse(fake()->iso8601()),
            fake()->url(),
        ),
    ]);

    $evaluateDependabotUpdateFailed = $this->application()->make(EvaluateDependabotUpdateFailed::class);
    $evaluateDependabotUpdateFailed->handle(new WorkflowRunsFailed($repository, $failedWorkflowRuns));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($repository): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($repository): bool {
                return $conditionObservation->alertType instanceof DependabotUpdateFailed
                    && $conditionObservation->subject instanceof Repository
                    && $conditionObservation->subject->is($repository);
            });
        },
    );
});

test('handle observes nothing for failed runs of other workflows', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $failedWorkflowRuns = new CollectedWorkflowRunCollection([
        new CollectedWorkflowRun(
            sprintf('.github/workflows/%s.yml', fake()->slug()),
            Assert::isInstanceOf(fake()->randomElement(WorkflowRunOutcome::cases()), WorkflowRunOutcome::class),
            CarbonImmutable::parse(fake()->iso8601()),
            fake()->url(),
        ),
    ]);

    $evaluateDependabotUpdateFailed = $this->application()->make(EvaluateDependabotUpdateFailed::class);
    $evaluateDependabotUpdateFailed->handle(new WorkflowRunsFailed(Repository::factory()->create(), $failedWorkflowRuns));

    $busFake->assertNotDispatched(HandleConditionObservations::class);
});
