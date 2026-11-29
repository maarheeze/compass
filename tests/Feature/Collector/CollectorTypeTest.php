<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\Issues\Jobs\CollectIssues;
use Maarheeze\Compass\Collector\PullRequests\Jobs\CollectPullRequests;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\Repositories\Jobs\CollectRepositories;
use Maarheeze\Compass\Collector\SiteProcesses\Jobs\CollectSiteProcessesOfSites;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSites;
use Maarheeze\Compass\Collector\Sites\Jobs\CollectSites;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRunsOfRepositories;
use Maarheeze\Uuid\Uuid;

test('job is the job that collects the collector type', function (
    CollectorType $collectorType,
    string $jobClass,
): void {
    $job = $collectorType->job(Uuid::generate(), fake()->slug());

    expect($job)
        ->toBeInstanceOf($jobClass);
})->with([
    'issues' => [CollectorType::ISSUES, CollectIssues::class],
    'pull requests' => [CollectorType::PULL_REQUESTS, CollectPullRequests::class],
    'repositories' => [CollectorType::REPOSITORIES, CollectRepositories::class],
    'site processes' => [CollectorType::SITE_PROCESSES, CollectSiteProcessesOfSites::class],
    'site reports' => [CollectorType::SITE_REPORTS, InspectSites::class],
    'sites' => [CollectorType::SITES, CollectSites::class],
    'workflow runs' => [CollectorType::WORKFLOW_RUNS, CollectWorkflowRunsOfRepositories::class],
]);

test('scheduled priority is the queue priority of a scheduled run of the collector type', function (
    CollectorType $collectorType,
    QueuePriority $queuePriority,
): void {
    $scheduledPriority = $collectorType->scheduledPriority();

    expect($scheduledPriority)
        ->toBe($queuePriority);
})->with([
    'issues' => [CollectorType::ISSUES, QueuePriority::MEDIUM],
    'pull requests' => [CollectorType::PULL_REQUESTS, QueuePriority::MEDIUM],
    'repositories' => [CollectorType::REPOSITORIES, QueuePriority::LOW],
    'site processes' => [CollectorType::SITE_PROCESSES, QueuePriority::LOW],
    'site reports' => [CollectorType::SITE_REPORTS, QueuePriority::MEDIUM],
    'sites' => [CollectorType::SITES, QueuePriority::MEDIUM],
    'workflow runs' => [CollectorType::WORKFLOW_RUNS, QueuePriority::LOW],
]);

test('requires schedule is true for the workflow runs, whose window comes from their schedule', function (): void {
    $requiresSchedule = CollectorType::WORKFLOW_RUNS->requiresSchedule();

    expect($requiresSchedule)
        ->toBeTrue();
});

test('requires schedule is false for the collector types that do not need one', function (CollectorType $collectorType): void {
    $requiresSchedule = $collectorType->requiresSchedule();

    expect($requiresSchedule)
        ->toBeFalse();
})->with([
    'issues' => [CollectorType::ISSUES],
    'pull requests' => [CollectorType::PULL_REQUESTS],
    'repositories' => [CollectorType::REPOSITORIES],
    'site processes' => [CollectorType::SITE_PROCESSES],
    'site reports' => [CollectorType::SITE_REPORTS],
    'sites' => [CollectorType::SITES],
]);
