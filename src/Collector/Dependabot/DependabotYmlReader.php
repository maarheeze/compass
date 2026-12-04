<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Dependabot;

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Parser;
use Webmozart\Assert\Assert;

use function array_key_exists;

readonly class DependabotYmlReader
{
    public function __construct(
        private Parser $parser,
    ) {
    }

    /**
     * @throws ParseException
     */
    public function updateEntries(string $yaml): DependabotUpdateEntryCollection
    {
        $dependabotYml = Assert::isArray($this->parser->parse($yaml));
        $dependabotUpdateEntries = new DependabotUpdateEntryCollection();

        if (!array_key_exists('updates', $dependabotYml)) {
            return $dependabotUpdateEntries;
        }

        foreach (Assert::isList($dependabotYml['updates']) as $settings) {
            $dependabotUpdateEntries->push(new DependabotUpdateEntry(Assert::isMap($settings)));
        }

        return $dependabotUpdateEntries;
    }
}
