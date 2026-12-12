<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Maarheeze\Compass\Alerts\AlertReason;
use Webmozart\Assert\Assert;

use function array_key_exists;

/**
 * @implements CastsAttributes<?AlertReason, ?AlertReason>
 */
class AlertReasonCast implements CastsAttributes
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?AlertReason
    {
        if (!array_key_exists('reason_key', $attributes) || $attributes['reason_key'] === null) {
            return null;
        }

        return new AlertReason(
            Assert::string($attributes['reason_key']),
            Assert::nullOrString($attributes['reason_value']),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array{reason_key: ?string, reason_value: ?string}
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [
                'reason_key' => null,
                'reason_value' => null,
            ];
        }

        Assert::isInstanceOf($value, AlertReason::class);

        return [
            'reason_key' => $value->translationKey,
            'reason_value' => $value->value,
        ];
    }
}
