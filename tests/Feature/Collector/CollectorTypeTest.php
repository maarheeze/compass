<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\Jobs\CollectDependabotSecurityAlerts;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs\CollectDependabotSecurityUpdatesOfRepositories;
use Maarheeze\Compass\Collector\Issues\Jobs\CollectIssues;
use Maarheeze\Compass\Collector\PullRequests\Jobs\CollectPullRequests;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\Repositories\Jobs\CollectRepositories;
use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitorsOfServers;
use Maarheeze\Compass\Collector\SiteProcesses\Jobs\CollectSiteProcessesOfSites;
use Maarheeze\Compass\Collector\Sites\Jobs\CollectSites;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRunsOfRepositories;
use Maarheeze\Uuid\Uuid;

test('job is the job that collects the collector type', function (
    CollectorType $collectorType,
    string $jobClass,
): void {
    $job = $collectorType->job(Uuid::generate(), fake()->slug());

    expect($job::class)
        ->toBe($jobClass);
})->with([
    'dependabot security alerts' => [CollectorType::DEPENDABOT_SECURITY_ALERTS, CollectDependabotSecurityAlerts::class],
    'dependabot security updates' => [
        CollectorType::DEPENDABOT_SECURITY_UPDATES,
        CollectDependabotSecurityUpdatesOfRepositories::class,
    ],
    'issues' => [CollectorType::ISSUES, CollectIssues::class],
    'pull requests' => [CollectorType::PULL_REQUESTS, CollectPullRequests::class],
    'repositories' => [CollectorType::REPOSITORIES, CollectRepositories::class],
    'server monitors' => [CollectorType::SERVER_MONITORS, CollectServerMonitorsOfServers::class],
    'site processes' => [CollectorType::SITE_PROCESSES, CollectSiteProcessesOfSites::class],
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
    'dependabot security alerts' => [CollectorType::DEPENDABOT_SECURITY_ALERTS, QueuePriority::LOW],
    'dependabot security updates' => [CollectorType::DEPENDABOT_SECURITY_UPDATES, QueuePriority::LOW],
    'issues' => [CollectorType::ISSUES, QueuePriority::MEDIUM],
    'pull requests' => [CollectorType::PULL_REQUESTS, QueuePriority::MEDIUM],
    'repositories' => [CollectorType::REPOSITORIES, QueuePriority::LOW],
    'server monitors' => [CollectorType::SERVER_MONITORS, QueuePriority::LOW],
    'site processes' => [CollectorType::SITE_PROCESSES, QueuePriority::LOW],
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
    'dependabot security alerts' => [CollectorType::DEPENDABOT_SECURITY_ALERTS],
    'dependabot security updates' => [CollectorType::DEPENDABOT_SECURITY_UPDATES],
    'issues' => [CollectorType::ISSUES],
    'pull requests' => [CollectorType::PULL_REQUESTS],
    'repositories' => [CollectorType::REPOSITORIES],
    'server monitors' => [CollectorType::SERVER_MONITORS],
    'site processes' => [CollectorType::SITE_PROCESSES],
    'sites' => [CollectorType::SITES],
]);
