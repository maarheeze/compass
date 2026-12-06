<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class SourceConfigs
{
    private const string REMOVED_CLIENT_DRIVER = 'compass-client';

    /**
     * @param array<mixed> $sources
     */
    public function __construct(
        private CollectorLogger $collectorLogger,
        private array $sources,
    ) {
    }

    /**
     * @return list<SourceConfig>
     */
    public function all(): array
    {
        $sourceConfigs = [];

        foreach ($this->sources as $source => $settings) {
            $sourceConfig = new SourceConfig(Assert::stringNotEmpty($source), Assert::isMap($settings));

            if ($sourceConfig->driver() === self::REMOVED_CLIENT_DRIVER) {
                $this->collectorLogger->debug('Source ignored, the client is no longer a source', ['source' => $source]);

                continue;
            }

            $sourceConfigs[] = $sourceConfig;
        }

        return $sourceConfigs;
    }

    public function get(string $source): SourceConfig
    {
        Assert::keyExists($this->sources, $source);

        return new SourceConfig($source, Assert::isMap($this->sources[$source]));
    }

    public function has(string $source): bool
    {
        return array_key_exists($source, $this->sources);
    }
}
