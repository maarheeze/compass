<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Issues;

use Maarheeze\Compass\Collector\SourceConfig;
use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class IssuePriorityMapping
{
    private ?string $issueFieldName;

    /** @var array<string, IssuePriority> */
    private array $issuePriorities;

    public function __construct(
        SourceConfig $sourceConfig,
    ) {
        $issuePrioritiesSetting = $sourceConfig->mapSetting('issue_priorities');

        $this->issueFieldName = $this->issueFieldNameOfSetting($issuePrioritiesSetting);
        $this->issuePriorities = $this->issuePrioritiesOfSetting($issuePrioritiesSetting);
    }

    public function issuePriority(string $issueFieldName, string $optionName): ?IssuePriority
    {
        if ($issueFieldName !== $this->issueFieldName || !array_key_exists($optionName, $this->issuePriorities)) {
            return null;
        }

        return $this->issuePriorities[$optionName];
    }

    /**
     * @param array<string, mixed> $issuePrioritiesSetting
     */
    private function issueFieldNameOfSetting(array $issuePrioritiesSetting): ?string
    {
        if ($issuePrioritiesSetting === []) {
            return null;
        }

        Assert::keyExists($issuePrioritiesSetting, 'field');

        return Assert::stringNotEmpty($issuePrioritiesSetting['field']);
    }

    /**
     * @param array<string, mixed> $issuePrioritiesSetting
     *
     * @return array<string, IssuePriority>
     */
    private function issuePrioritiesOfSetting(array $issuePrioritiesSetting): array
    {
        if ($issuePrioritiesSetting === []) {
            return [];
        }

        Assert::keyExists($issuePrioritiesSetting, 'options');

        $issuePriorities = [];

        foreach (Assert::isMap($issuePrioritiesSetting['options']) as $optionName => $configuredIssuePriority) {
            $issuePriorities[$optionName] = Assert::isInstanceOf($configuredIssuePriority, IssuePriority::class);
        }

        return $issuePriorities;
    }
}
