<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Authentication;

use Exception;

class MembershipNotAnswered extends Exception
{
    public function __construct()
    {
        parent::__construct('GitHub did not answer whether the user is an active member.');
    }
}
