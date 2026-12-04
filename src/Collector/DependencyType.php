<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum DependencyType: string implements LabelledEnum
{
    case DIRECT = 'DIRECT';
    case TRANSITIVE = 'TRANSITIVE';

    public function labelKey(): string
    {
        return sprintf('compass::dependency-type.%s', $this->name);
    }
}
