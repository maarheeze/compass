<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Lock;

use JsonException;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageLockPackage;
use Webmozart\Assert\Assert;

use function array_key_exists;
use function json_decode;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strlen;
use function substr;

use const JSON_THROW_ON_ERROR;

readonly class PackageLockReader
{
    private const string NODE_MODULES_PREFIX = 'node_modules/';

    private const int NPM_6_LOCK_FILE_VERSION = 1;

    public function __construct(
        private CollectorLogger $collectorLogger,
    ) {
    }

    /**
     * @throws JsonException
     */
    public function read(string $json): PackageLockSummary
    {
        $packageLock = Assert::isArray(json_decode($json, true, flags: JSON_THROW_ON_ERROR));

        if ($packageLock['lockfileVersion'] === self::NPM_6_LOCK_FILE_VERSION) {
            $this->collectorLogger->debug('Package lock skipped, lock file version 1 is not read');

            return new PackageLockSummary(new PackageLockPackageCollection());
        }

        Assert::inArray($packageLock['lockfileVersion'], [2, 3]);

        $lockedPackages = new PackageLockPackageCollection();

        foreach (Assert::isMap($packageLock['packages']) as $path => $packageResponse) {
            Assert::isArray($packageResponse);

            $packageName = $this->getInstalledPackageName($path, $packageResponse);

            if ($packageName === null) {
                continue;
            }

            $lockedPackages->push(new PackageLockPackage([
                'name' => $packageName,
                'version' => Assert::string($packageResponse['version']),
                'section' => $this->getSection($packageResponse),
            ]));
        }

        return new PackageLockSummary($lockedPackages);
    }

    /**
     * @param array<mixed> $packageResponse
     */
    private function getInstalledPackageName(string $path, array $packageResponse): ?string
    {
        if (!str_starts_with($path, self::NODE_MODULES_PREFIX)) {
            return null;
        }

        $packageName = substr($path, strlen(self::NODE_MODULES_PREFIX));

        if (str_contains($packageName, sprintf('/%s', self::NODE_MODULES_PREFIX))) {
            return null;
        }

        if (array_key_exists('link', $packageResponse) && $packageResponse['link'] === true) {
            return null;
        }

        return $packageName;
    }

    /**
     * @param array<mixed> $packageResponse
     */
    private function getSection(array $packageResponse): PackageSection
    {
        if (array_key_exists('dev', $packageResponse) && $packageResponse['dev'] === true) {
            return PackageSection::DEVELOPMENT;
        }

        return PackageSection::PRODUCTION;
    }
}
