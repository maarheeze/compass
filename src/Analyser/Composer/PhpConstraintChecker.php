<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Composer;

use Composer\Semver\Constraint\Constraint;
use Composer\Semver\VersionParser;
use Maarheeze\Compass\Models\Repository;

use function sprintf;

readonly class PhpConstraintChecker
{
    public function __construct(
        private VersionParser $versionParser,
    ) {
    }

    public function allowsLowerThanSites(Repository $repository): bool
    {
        $phpConstraint = $repository->composerJson?->php_constraint;
        $lowestSitePhpVersion = $repository->sites->lowestPhpVersion();

        if ($phpConstraint === null || $lowestSitePhpVersion === null) {
            return false;
        }

        $belowLowestSitePhpVersion = new Constraint(
            '<',
            sprintf('%s-dev', $this->versionParser->normalize($lowestSitePhpVersion)),
        );

        return $this->versionParser->parseConstraints($phpConstraint)->matches($belowLowestSitePhpVersion);
    }

    public function isApplicable(Repository $repository): bool
    {
        return $repository->composer_json_version !== null
            && $repository->composerJson?->php_constraint !== null
            && $repository->sites->lowestPhpVersion() !== null;
    }
}
