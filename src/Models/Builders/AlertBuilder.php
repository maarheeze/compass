<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Maarheeze\Compass\Alerts\AlertStatus;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

/**
 * @extends SubjectBuilder<Alert>
 */
class AlertBuilder extends SubjectBuilder
{
    public function dashboardListed(AlertTypes $alertTypes): AlertCollection
    {
        return $this
            ->notDone()
            ->listed()
            ->sortedByLevel($alertTypes);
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

    public function notDone(): self
    {
        return $this->whereNot('status', AlertStatus::DONE);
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

    public function ofType(AlertType $alertType): self
    {
        return $this->where('alert_type_identifier', $alertType->identifier());
    }

    public function shown(Alert $alert): Alert
    {
        return $this
            ->whereKey($alert->id)
            ->listed()
            ->sole();
    }

    public function subjectListed(): AlertCollection
    {
        return $this
            ->notDone()
            ->listed();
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
