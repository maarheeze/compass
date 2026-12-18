<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Maarheeze\Compass\Alerts\AlertSubject;

/**
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
abstract class SubjectBuilder extends Builder
{
    public function ofSubject(AlertSubject&Model $alertSubject): static
    {
        return $this->whereMorphedTo('subject', $alertSubject);
    }
}
