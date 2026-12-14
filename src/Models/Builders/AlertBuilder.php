<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Maarheeze\Compass\Alerts\AlertStatus;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

/**
 * @extends SubjectBuilder<Alert>
 */
class AlertBuilder extends SubjectBuilder
{
    public function assigned(): self
    {
        return $this->whereNotNull('assignee_id');
    }

    public function done(): self
    {
        return $this->where('status', AlertStatus::DONE);
    }

    public function doneBefore(CarbonImmutable $moment): self
    {
        return $this->where('done_at', '<', $moment);
    }

    public function listed(): AlertCollection
    {
        return Assert::isInstanceOf(
            $this
                ->with('assignee')
                ->withSubject()
                ->latest()
                ->get(),
            AlertCollection::class,
        );
    }

    public function muted(): self
    {
        return $this->where('is_muted', true);
    }

    public function notAssignedTo(User $user): self
    {
        return $this->where(static function (self $alertQuery) use ($user): void {
            $alertQuery
                ->whereNull('assignee_id')
                ->orWhereNot('assignee_id', $user->id);
        });
    }

    public function notDone(): self
    {
        return $this->whereNot('status', AlertStatus::DONE);
    }

    public function notMuted(): self
    {
        return $this->where('is_muted', false);
    }

    public function ofRepository(Repository $repository): self
    {
        return $this->where(static function (self $alertQuery) use ($repository): void {
            $alertQuery->ofSubject($repository);
            $alertQuery->orWhereHasMorph(
                'subject',
                [SecurityAlert::class],
                static function (QueryBuilder $securityAlertQuery) use ($repository): void {
                    $securityAlertQuery->where('repository_id', $repository->id);
                },
            );
        });
    }

    public function ofSameSubjectAs(Alert $alert): self
    {
        return $this
            ->where('subject_type', $alert->subject_type)
            ->where('subject_id', $alert->subject_id);
    }

    public function ofSameTypeAs(Alert $alert): self
    {
        return $this->where('alert_type_identifier', $alert->alert_type_identifier);
    }

    public function ofServer(Server $server): self
    {
        return $this->where(static function (self $alertQuery) use ($server): void {
            $alertQuery->ofSubject($server);
            $alertQuery->orWhereHasMorph(
                'subject',
                [ServerMonitor::class],
                static function (QueryBuilder $serverMonitorQuery) use ($server): void {
                    $serverMonitorQuery->where('server_id', $server->id);
                },
            );
        });
    }

    public function ofSite(Site $site): self
    {
        return $this->where(static function (self $alertQuery) use ($site): void {
            $alertQuery->ofSiteOrItsReports($site);
            $alertQuery->orWhereHasMorph(
                'subject',
                [SiteEndpoint::class],
                static function (QueryBuilder $siteEndpointQuery) use ($site): void {
                    $siteEndpointQuery->whereRelation('siteReport', 'site_id', $site->id);
                },
            );
        });
    }

    public function ofType(AlertType $alertType): self
    {
        return $this->where('alert_type_identifier', $alertType->identifier());
    }

    public function withSubject(): self
    {
        return $this->with(['subject' => static function (MorphTo $subjectRelation): void {
            $subjectRelation->morphWith([
                SecurityAlert::class => ['repository'],
                ServerMonitor::class => ['server'],
                SiteEndpoint::class => ['siteReport.site'],
                SiteReport::class => ['site'],
            ]);
        },
        ]);
    }
}
