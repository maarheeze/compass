<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class SourceConfig
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        public string $key,
        private array $settings,
    ) {
    }

    public function driver(): string
    {
        return $this->setting('driver');
    }

    public function hasSetting(string $settingName): bool
    {
        return array_key_exists($settingName, $this->settings) && $this->settings[$settingName] !== null;
    }

    public function integerSetting(string $settingName): int
    {
        Assert::keyExists($this->settings, $settingName);

        return (int) Assert::integerish($this->settings[$settingName]);
    }

    /**
     * @return list<mixed>
     */
    public function listSetting(string $settingName): array
    {
        if (!array_key_exists($settingName, $this->settings)) {
            return [];
        }

        return Assert::isList($this->settings[$settingName]);
    }

    /**
     * @return array<string, mixed>
     */
    public function mapSetting(string $settingName): array
    {
        if (!array_key_exists($settingName, $this->settings)) {
            return [];
        }

        return Assert::isMap($this->settings[$settingName]);
    }

    /**
     * @return array<string, ScheduleFrequency>
     */
    public function schedule(): array
    {
        if (!array_key_exists('schedule', $this->settings)) {
            return [];
        }

        $schedule = [];

        foreach (Assert::isMap($this->settings['schedule']) as $collector => $scheduleFrequency) {
            $schedule[$collector] = Assert::isInstanceOf($scheduleFrequency, ScheduleFrequency::class);
        }

        return $schedule;
    }

    public function setting(string $settingName): string
    {
        Assert::keyExists($this->settings, $settingName);

        return Assert::stringNotEmpty($this->settings[$settingName]);
    }
}
