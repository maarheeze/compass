<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Collector\Dependabot\DependabotYmlReader;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Webmozart\Assert\InvalidArgumentException;

test('update entries are the entries under updates in the dependabot yml', function (): void {
    $settings = [
        [
            'package-ecosystem' => 'npm',
            'directory' => '/',
            'schedule' => ['interval' => 'weekly'],
            'allow' => [['dependency-type' => 'all']],
        ],
        [
            'package-ecosystem' => 'composer',
            'directory' => sprintf('/%s', fake()->slug()),
        ],
    ];

    $dependabotYmlReader = $this->application()->make(DependabotYmlReader::class);
    $dependabotUpdateEntries = $dependabotYmlReader->updateEntries(Yaml::dump([
        'version' => 2,
        'updates' => $settings,
    ]));

    expect($dependabotUpdateEntries->map(static function (DependabotUpdateEntry $dependabotUpdateEntry): array {
        return $dependabotUpdateEntry->settings;
    })->all())
        ->toBe($settings);
});

test('update entries are empty when the dependabot yml has no updates', function (): void {
    $dependabotYmlReader = $this->application()->make(DependabotYmlReader::class);
    $dependabotUpdateEntries = $dependabotYmlReader->updateEntries(Yaml::dump(['version' => 2]));

    expect($dependabotUpdateEntries)
        ->toBeEmpty();
});

test('update entries throw when an update has no package ecosystem', function (): void {
    $dependabotYmlReader = $this->application()->make(DependabotYmlReader::class);
    $dependabotYmlReader->updateEntries(Yaml::dump([
        'version' => 2,
        'updates' => [
            ['directory' => '/'],
        ],
    ]));
})->throws(InvalidArgumentException::class);

test('update entries throw when the dependabot yml is not valid yaml', function (): void {
    $dependabotYmlReader = $this->application()->make(DependabotYmlReader::class);
    $dependabotYmlReader->updateEntries("updates:\n  - [");
})->throws(ParseException::class);
