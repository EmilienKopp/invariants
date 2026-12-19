<?php

namespace Splitstack\Invariants\Tests\Fixtures\Registry;

use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;

class Shipment implements EnforcesInvariants
{
    use AssertsInvariants;

    public function __construct(private readonly string $carrier) {}

    /**
     * Reads constructed state in its body, so it can't be built without an instance.
     */
    protected function knownCarrier(): Invariant
    {
        $carrier = strtoupper($this->carrier);

        return Invariant::make(rule: fn () => $carrier !== '', message: 'Carrier required');
    }
}
