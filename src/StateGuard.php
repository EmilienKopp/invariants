<?php

namespace Splitstack\Invariants;

use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Support\InvariantReflector;

/**
 * An Invariant used as an inline guard clause rather than an auto-discovered
 * class invariant. Because {@see InvariantReflector}
 * matches the Invariant return type exactly, methods typed `: StateGuard` are
 * deliberately skipped by assertInvariants(). Use it for ad-hoc state checks
 * you evaluate yourself, e.g. `StateGuard::make(...)->checks()`.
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
