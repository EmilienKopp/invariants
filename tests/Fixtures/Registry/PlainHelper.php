<?php

namespace Splitstack\Invariants\Tests\Fixtures\Registry;

use Splitstack\Invariants\Invariant;

/**
 * Does not implement EnforcesInvariants, so it is never registered.
 */
class PlainHelper
{
    public function rule(): Invariant
    {
        return Invariant::make(rule: fn () => true, message: 'ok');
    }
}
