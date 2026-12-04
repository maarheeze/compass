<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Dependabot;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\MessageBag;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

use function array_fill_keys;
use function array_key_exists;
use function array_keys;

readonly class DependabotRulesChecker
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private ConfigurationRepository $configuration,
        private DependabotCoverageChecker $dependabotCoverageChecker,
        private Translator $translator,
        private ValidationFactory $validationFactory,
    ) {
    }

    public function breaksAnyRule(Repository $repository): bool
    {
        $dependabotYml = $repository->dependabotYml;

        if ($dependabotYml === null) {
            return false;
        }

        return $dependabotYml->update_entries->contains(
            function (DependabotUpdateEntry $dependabotUpdateEntry) use ($repository): bool {
                return $this->brokenRuleMessages($repository, $dependabotUpdateEntry)->isNotEmpty();
            },
        );
    }

    public function breaksRules(Repository $repository, PackageEcosystem $packageEcosystem): bool
    {
        if (!$this->isApplicable($repository, $packageEcosystem)) {
            return false;
        }

        $dependabotYml = Assert::isInstanceOf($repository->dependabotYml, DependabotYml::class);

        return $dependabotYml->update_entries
            ->updateEntriesOfPackageEcosystem($packageEcosystem->value)
            ->contains(function (DependabotUpdateEntry $dependabotUpdateEntry) use ($repository): bool {
                return $this->brokenRuleMessages($repository, $dependabotUpdateEntry)->isNotEmpty();
            });
    }

    /**
     * @return Collection<string, Collection<int, string>>
     */
    public function brokenRuleMessages(
        Repository $repository,
        DependabotUpdateEntry $dependabotUpdateEntry,
    ): Collection {
        if (!$this->isChecked($repository, $dependabotUpdateEntry)) {
            return new Collection();
        }

        $packageEcosystem = PackageEcosystem::from($dependabotUpdateEntry->packageEcosystem());
        $rules = $this->rules($packageEcosystem);
        $validator = $this->validationFactory->make(
            $dependabotUpdateEntry->settings,
            $rules,
            [],
            $this->attributeNames($rules),
        );
        $brokenRuleMessages = $this->messagesPerSetting($validator->errors());
        $this->collectorLogger->debug('Dependabot update entry checked against the rules', [
            'repository' => $repository->name,
            'package_ecosystem' => $packageEcosystem->value,
            'broken_rule_messages' => $brokenRuleMessages->toArray(),
        ]);

        return $brokenRuleMessages;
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
     * @param array<string, mixed> $rules
     *
     * @return array<string, string>
     */
    private function attributeNames(array $rules): array
    {
        return array_fill_keys(
            array_keys($rules),
            Assert::string($this->translator->get('compass::dependabot.setting')),
        );
    }

    private function isChecked(Repository $repository, DependabotUpdateEntry $dependabotUpdateEntry): bool
    {
        $packageEcosystem = PackageEcosystem::tryFrom($dependabotUpdateEntry->packageEcosystem());

        if ($packageEcosystem === null || !$dependabotUpdateEntry->coversDefaultBranch($repository->default_branch)) {
            $this->collectorLogger->debug('Dependabot update entry not checked against the rules', [
                'repository' => $repository->name,
                'package_ecosystem' => $dependabotUpdateEntry->packageEcosystem(),
            ]);

            return false;
        }

        return $this->isApplicable($repository, $packageEcosystem);
    }

    /**
     * @return Collection<string, Collection<int, string>>
     */
    private function messagesPerSetting(MessageBag $errors): Collection
    {
        return new Collection(Assert::isMap($errors->messages()))
            ->map(static function (mixed $settingMessages): Collection {
                return new Collection(Assert::isList($settingMessages))
                    ->map(static function (mixed $settingMessage): string {
                        return Assert::string($settingMessage);
                    });
            });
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
