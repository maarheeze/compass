<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Dependabot;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class DependabotRulesChecker
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private ConfigurationRepository $configuration,
        private DependabotCoverageChecker $dependabotCoverageChecker,
        private ValidationFactory $validationFactory,
    ) {
    }

    public function breaksRules(Repository $repository, PackageEcosystem $packageEcosystem): bool
    {
        if (!$this->isApplicable($repository, $packageEcosystem)) {
            return false;
        }

        $dependabotYml = Assert::isInstanceOf($repository->dependabotYml, DependabotYml::class);
        $rules = $this->rules($packageEcosystem);
        $checkedUpdateEntries = $dependabotYml->updates
            ->updateEntriesCoveringDefaultBranch($repository->default_branch)
            ->updateEntriesOfPackageEcosystem($packageEcosystem->value);

        foreach ($checkedUpdateEntries as $checkedUpdateEntry) {
            $validator = $this->validationFactory->make($checkedUpdateEntry->settings, $rules);

            if ($validator->fails()) {
                $this->collectorLogger->debug('Dependabot update entry breaks the rules', [
                    'repository' => $repository->name,
                    'package_ecosystem' => $packageEcosystem->value,
                    'messages' => $validator->errors()->all(),
                ]);

                return true;
            }
        }

        $this->collectorLogger->debug('Dependabot update entries follow the rules', [
            'repository' => $repository->name,
            'package_ecosystem' => $packageEcosystem->value,
            'checked_update_entry_count' => $checkedUpdateEntries->count(),
        ]);

        return false;
    }

    public function isApplicable(Repository $repository, PackageEcosystem $packageEcosystem): bool
    {
        if ($this->rules($packageEcosystem) === []) {
            $this->collectorLogger->debug('Dependabot rules not configured', [
                'package_ecosystem' => $packageEcosystem->value,
            ]);

            return false;
        }

        $isApplicable = $this->dependabotCoverageChecker->isRequired($repository, $packageEcosystem)
            && !$this->dependabotCoverageChecker->isUncovered($repository, $packageEcosystem);
        $this->collectorLogger->debug('Dependabot rules applicability decided', [
            'repository' => $repository->name,
            'package_ecosystem' => $packageEcosystem->value,
            'is_applicable' => $isApplicable,
        ]);

        return $isApplicable;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(PackageEcosystem $packageEcosystem): array
    {
        $configuredRules = $this->configuration->array('compass.dependabot');

        if (!array_key_exists($packageEcosystem->value, $configuredRules)) {
            return [];
        }

        return Assert::isMap($configuredRules[$packageEcosystem->value]);
    }
}
