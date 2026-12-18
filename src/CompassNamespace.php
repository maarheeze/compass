<?php

declare(strict_types=1);

namespace Maarheeze\Compass;

use function sprintf;
use function str_starts_with;

readonly class CompassNamespace
{
    public function contains(string $className): bool
    {
        return str_starts_with($className, sprintf('%s\\', $this->name()));
    }

    public function name(): string
    {
        return __NAMESPACE__;
    }
}
