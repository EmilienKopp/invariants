<?php

namespace Splitstack\Invariants\Tests\Fixtures\Registry;

use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;

class Ledger implements EnforcesInvariants
{
    use AssertsInvariants;

    public function __construct(public int $balance = 0) {}

    protected function balanceNonNegative(): Invariant
    {
        return Invariant::make(
            rule: fn ($v) => $v >= 0,
            message: 'Balance cannot be negative',
            touches: ['balance'],
        );
    }

    public function canClose(): StateGuard
    {
        return StateGuard::make(
            rule: fn () => $this->balance === 0,
            message: 'Balance must be zero to close',
        );
    }

    /**
     * Takes an argument, so it is a helper, not a rule.
     */
    public function atLeast(int $bound): Invariant
    {
        return Invariant::make(rule: fn ($v) => $v >= $bound, message: "At least {$bound}", touches: ['balance']);
    }
}
