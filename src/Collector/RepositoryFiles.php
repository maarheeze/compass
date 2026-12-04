<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Models\Repository;

readonly class RepositoryFiles
{
    /**
     * @return Collection<int, RepositoryFile>
     */
    public function collectedFiles(Repository $repository): Collection
    {
        return new Collection($this->filesInOrder())
            ->filter(static function (RepositoryFile $repositoryFile) use ($repository): bool {
                return match ($repositoryFile) {
                    RepositoryFile::COMPOSER_JSON => $repository->composerJson !== null,
                    RepositoryFile::COMPOSER_LOCK => $repository->composerLock !== null,
                    RepositoryFile::DEPENDABOT_YML => $repository->dependabotYml !== null,
                    RepositoryFile::PACKAGE_JSON => $repository->packageJson !== null,
                    RepositoryFile::PACKAGE_LOCK => $repository->packageLock !== null,
                };
            })
            ->values();
    }

    /**
     * @return list<RepositoryFile>
     */
    private function filesInOrder(): array
    {
        return [
            RepositoryFile::DEPENDABOT_YML,
            RepositoryFile::COMPOSER_JSON,
            RepositoryFile::COMPOSER_LOCK,
            RepositoryFile::PACKAGE_JSON,
            RepositoryFile::PACKAGE_LOCK,
        ];
    }
}
