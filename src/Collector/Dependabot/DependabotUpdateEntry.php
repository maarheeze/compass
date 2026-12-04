<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Dependabot;

use JsonSerializable;
use Webmozart\Assert\Assert;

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
}
