<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Alerts\AlertCheckState;
use Maarheeze\Compass\Alerts\AlertCheckStateClassifier;
use Maarheeze\Compass\Models\AlertCheck;

/**
 * @extends Collection<array-key, AlertCheck>
 */
class AlertCheckCollection extends Collection
{
    public function failing(AlertCheckStateClassifier $alertCheckStateClassifier): self
    {
        return $this->filter(static function (AlertCheck $alertCheck) use ($alertCheckStateClassifier): bool {
            return $alertCheckStateClassifier->classify($alertCheck) === AlertCheckState::FAILING;
        });
    }

    public function notFailing(AlertCheckStateClassifier $alertCheckStateClassifier): self
    {
        return $this->filter(static function (AlertCheck $alertCheck) use ($alertCheckStateClassifier): bool {
            return $alertCheckStateClassifier->classify($alertCheck) !== AlertCheckState::FAILING;
        });
    }
}
