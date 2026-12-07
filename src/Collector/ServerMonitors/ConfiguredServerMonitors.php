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

        foreach ($sourceConfig->listSetting('monitors') as $monitorSetting) {
            $configuredServerMonitors->push($this->getConfiguredServerMonitor(Assert::isMap($monitorSetting)));
        }

        $this->configuredServerMonitors = $configuredServerMonitors;
    }

    public function configuredServerMonitors(): ConfiguredServerMonitorCollection
    {
        return $this->configuredServerMonitors;
    }

    /**
     * @param array<string, mixed> $monitorSetting
     */
    private function getConfiguredServerMonitor(array $monitorSetting): ConfiguredServerMonitor
    {
        Assert::keyExists($monitorSetting, 'type');
        Assert::keyExists($monitorSetting, 'operator');
        Assert::keyExists($monitorSetting, 'threshold');

        return new ConfiguredServerMonitor(
            Assert::isInstanceOf($monitorSetting['type'], ServerMonitorType::class),
            Assert::isInstanceOf($monitorSetting['operator'], ServerMonitorOperator::class),
            (float) Assert::numeric($monitorSetting['threshold']),
        );
    }
}
