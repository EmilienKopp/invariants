<?php

namespace Splitstack\Invariants;

use Splitstack\Invariants\Contracts\EnforcesInvariants;

/**
 * Skips auto-discovery by the invariant system.
 * Use it for ad-hoc state checks you evaluate yourself
 */
class StateGuard extends Invariant
{
    /**
     * Alias for {@see Invariant::holds()} that reads naturally at a guard call site.
     *
     * @param  EnforcesInvariants|null  $subject  required when the rule touches properties
     */
    public function checks(?EnforcesInvariants $subject = null): bool
    {
        return $this->holds($subject);
    }
}
