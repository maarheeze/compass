<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Webmozart\Assert\Assert;

use function json_decode;
use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * @implements CastsAttributes<DependabotUpdateEntryCollection, DependabotUpdateEntryCollection>
 */
class DependabotUpdateEntriesCast implements CastsAttributes
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): DependabotUpdateEntryCollection
    {
        $dependabotUpdateEntries = new DependabotUpdateEntryCollection();

        foreach (Assert::isList(json_decode(Assert::string($value), true, 512, JSON_THROW_ON_ERROR)) as $settings) {
            $dependabotUpdateEntries->push(new DependabotUpdateEntry(Assert::isMap($settings)));
        }

        return $dependabotUpdateEntries;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        Assert::isInstanceOf($value, DependabotUpdateEntryCollection::class);

        return json_encode($value, JSON_THROW_ON_ERROR);
    }
}
