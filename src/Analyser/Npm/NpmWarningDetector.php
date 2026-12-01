<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Npm;

use Maarheeze\Compass\Models\Repository;

readonly class NpmWarningDetector
{
    public function detect(Repository $repository): ?NpmWarning
    {
        if (!$this->isApplicable($repository, NpmWarning::WITHOUT_LOCK)) {
            return null;
        }

        if ($repository->package_lock_version !== null) {
            return null;
        }

        return NpmWarning::WITHOUT_LOCK;
    }

    public function isApplicable(Repository $repository, NpmWarning $npmWarning): bool
    {
        if ($repository->package_json_version === null || $repository->packageJson === null) {
            return false;
        }

        return match ($npmWarning) {
            NpmWarning::WITHOUT_LOCK => true,
        };
    }
}
