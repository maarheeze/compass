<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Json;

use JsonException;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Webmozart\Assert\Assert;

use function array_key_exists;
use function json_decode;

use const JSON_THROW_ON_ERROR;

readonly class PackageJsonReader
{
    /**
     * @throws JsonException
     */
    public function read(string $json): PackageJsonSummary
    {
        $packageJson = Assert::isArray(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
        $productionPackages = $this->getPackages(
            $this->getDependencies($packageJson, 'dependencies'),
            PackageSection::PRODUCTION,
        );
        $developmentPackages = $this->getPackages(
            $this->getDependencies($packageJson, 'devDependencies'),
            PackageSection::DEVELOPMENT,
        );

        return new PackageJsonSummary($productionPackages->concat($developmentPackages));
    }

    /**
     * @param array<mixed> $packageJson
     *
     * @return array<string, mixed>
     */
    private function getDependencies(array $packageJson, string $section): array
    {
        if (!array_key_exists($section, $packageJson)) {
            return [];
        }

        return Assert::isMap($packageJson[$section]);
    }

    /**
     * @param array<string, mixed> $dependencies
     */
    private function getPackages(array $dependencies, PackageSection $section): PackageJsonPackageCollection
    {
        $packages = new PackageJsonPackageCollection();

        foreach ($dependencies as $name => $constraint) {
            $packages->push(new PackageJsonPackage([
                'name' => $name,
                'constraint' => Assert::string($constraint),
                'section' => $section,
            ]));
        }

        return $packages;
    }
}
