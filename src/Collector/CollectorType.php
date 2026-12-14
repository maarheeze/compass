<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs\CollectDependabotSecurityUpdatesOfRepositories;
use Maarheeze\Compass\Collector\Issues\Jobs\CollectIssues;
use Maarheeze\Compass\Collector\PullRequests\Jobs\CollectPullRequests;
use Maarheeze\Compass\Collector\Repositories\Jobs\CollectRepositories;
use Maarheeze\Compass\Collector\SecurityAlerts\Jobs\CollectSecurityAlerts;
use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitorsOfServers;
use Maarheeze\Compass\Collector\SiteProcesses\Jobs\CollectSiteProcessesOfSites;
use Maarheeze\Compass\Collector\Sites\Jobs\CollectSites;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRunsOfRepositories;
use Maarheeze\Compass\View\LabelledEnum;
use Maarheeze\Uuid\Uuid;

use function sprintf;

enum CollectorType: string implements LabelledEnum
{
    case DEPENDABOT_SECURITY_UPDATES = 'dependabot_security_updates';
    case ISSUES = 'issues';
    case PULL_REQUESTS = 'pull_requests';
    case REPOSITORIES = 'repositories';
    case SECURITY_ALERTS = 'security_alerts';
    case SERVER_MONITORS = 'server_monitors';
    case SITE_PROCESSES = 'site_processes';
    case SITES = 'sites';
    case WORKFLOW_RUNS = 'workflow_runs';

    /**
     * @return list<self>
     */
    public static function displayOrder(): array
    {
        return [
            self::REPOSITORIES,
            self::ISSUES,
            self::PULL_REQUESTS,
            self::WORKFLOW_RUNS,
            self::SECURITY_ALERTS,
            self::DEPENDABOT_SECURITY_UPDATES,
            self::SITES,
            self::SITE_PROCESSES,
            self::SERVER_MONITORS,
        ];
    }

    public function job(Uuid $runId, string $source): LockedJob
    {
        return match ($this) {
            self::DEPENDABOT_SECURITY_UPDATES => new CollectDependabotSecurityUpdatesOfRepositories($source),
            self::ISSUES => new CollectIssues($runId, $source),
            self::PULL_REQUESTS => new CollectPullRequests($runId, $source),
            self::REPOSITORIES => new CollectRepositories($runId, $source),
            self::SECURITY_ALERTS => new CollectSecurityAlerts($runId, $source),
            self::SERVER_MONITORS => new CollectServerMonitorsOfServers($source),
            self::SITE_PROCESSES => new CollectSiteProcessesOfSites($source),
            self::SITES => new CollectSites($runId, $source),
            self::WORKFLOW_RUNS => new CollectWorkflowRunsOfRepositories($source),
        };
    }

    public function labelKey(): string
    {
        return sprintf('compass::collector-type.%s', $this->name);
    }

    public function requiresSchedule(): bool
    {
        return $this === self::WORKFLOW_RUNS;
    }

    public function scheduledPriority(): QueuePriority
    {
        return match ($this) {
            self::DEPENDABOT_SECURITY_UPDATES,
            self::REPOSITORIES,
            self::SECURITY_ALERTS,
            self::SERVER_MONITORS,
            self::SITE_PROCESSES,
            self::WORKFLOW_RUNS => QueuePriority::LOW,
            self::ISSUES, self::PULL_REQUESTS, self::SITES => QueuePriority::MEDIUM,
        };
    }
}
