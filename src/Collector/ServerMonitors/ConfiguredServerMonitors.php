<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Maarheeze\Compass\Collections\ConfiguredServerMonitorCollection;
use Maarheeze\Compass\Collector\SourceConfig;
use Webmozart\Assert\Assert;

readonly class ConfiguredServerMonitors
{
    private ConfiguredServerMonitorCollection $configuredServerMonitors;

    public function __construct(
        SourceConfig $sourceConfig,
    ) {
        $configuredServerMonitors = new ConfiguredServerMonitorCollection();

        foreach ($sourceConfig->listSetting('monitors') as $configuredServerMonitorSetting) {
            $configuredServerMonitors->push($this->getConfiguredServerMonitor(Assert::isMap($configuredServerMonitorSetting)));
        }

        $this->configuredServerMonitors = $configuredServerMonitors;
    }

    public function configuredServerMonitors(): ConfiguredServerMonitorCollection
    {
        return $this->configuredServerMonitors;
    }

    /**
     * @param array<string, mixed> $configuredServerMonitorSetting
     */
    private function getConfiguredServerMonitor(array $configuredServerMonitorSetting): ConfiguredServerMonitor
    {
        Assert::keyExists($configuredServerMonitorSetting, 'type');
        Assert::keyExists($configuredServerMonitorSetting, 'operator');
        Assert::keyExists($configuredServerMonitorSetting, 'threshold');

        return new ConfiguredServerMonitor(
            Assert::isInstanceOf($configuredServerMonitorSetting['type'], ServerMonitorType::class),
            Assert::isInstanceOf($configuredServerMonitorSetting['operator'], ServerMonitorOperator::class),
            (float) Assert::numeric($configuredServerMonitorSetting['threshold']),
        );
    }
}
