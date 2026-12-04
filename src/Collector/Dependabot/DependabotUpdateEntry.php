<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Dependabot;

use JsonSerializable;
use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class DependabotUpdateEntry implements JsonSerializable
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        public array $settings,
    ) {
        Assert::keyExists($settings, 'package-ecosystem');
        Assert::string($settings['package-ecosystem']);
    }

    public function coversDefaultBranch(string $defaultBranch): bool
    {
        $targetBranch = $this->targetBranch();

        return $targetBranch === null || $targetBranch === $defaultBranch;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->settings;
    }

    public function packageEcosystem(): string
    {
        return Assert::string($this->settings['package-ecosystem']);
    }

    public function targetBranch(): ?string
    {
        if (!array_key_exists('target-branch', $this->settings)) {
            return null;
        }

        return Assert::string($this->settings['target-branch']);
    }
}
