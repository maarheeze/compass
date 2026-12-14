<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collections\SecurityAlertCollection;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Models\Scopes\RegisteredAlertTypes;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<SecurityAlert>
 */
class SecurityAlertBuilder extends Builder
{
    public function closed(): self
    {
        return $this->whereNotNull('closed_at');
    }

    public function listed(): SecurityAlertCollection
    {
        $listedSecurityAlerts = $this
            ->inOrderOf('severity', SecurityAlertSeverity::mostSevereFirst())
            ->oldest('opened_at')
            ->get();

        return Assert::isInstanceOf($listedSecurityAlerts, SecurityAlertCollection::class);
    }

    public function linkedToRepository(): self
    {
        return $this->whereNotNull('repository_id');
    }

    public function notReturnedByRun(Uuid $runId): self
    {
        return $this->whereNot('run_id', $runId);
    }

    /**
     * @param Collection<int, string> $externalReferences
     */
    public function ofExternalReferences(Collection $externalReferences): self
    {
        return $this->whereIn('external_reference', $externalReferences);
    }

    public function ofSource(string $source): self
    {
        return $this->where('source', $source);
    }

    public function open(): self
    {
        return $this->whereNull('closed_at');
    }

    public function withoutAnyAlert(): self
    {
        return $this->whereDoesntHave('alerts', static function (AlertBuilder $alertQuery): void {
            $alertQuery->withoutGlobalScope(RegisteredAlertTypes::class);
        });
    }
}
