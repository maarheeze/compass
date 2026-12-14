<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Models\DependabotSecurityAlert;
use Maarheeze\Uuid\Uuid;

/**
 * @extends Builder<DependabotSecurityAlert>
 */
class DependabotSecurityAlertBuilder extends Builder
{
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
}
