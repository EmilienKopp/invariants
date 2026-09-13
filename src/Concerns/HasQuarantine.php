<?php

namespace Splitstack\Invariants\Concerns;

use Splitstack\Invariants\Contracts\EnforcesInvariants;

/**
 * Quarantine state for a subject implementing {@see EnforcesInvariants}.
 */
trait HasQuarantine
{
    private bool $__quarantined = false;

    /** @var list<string> */
    private array $__quarantineReasons = [];

    public function quarantine(string $reason): void
    {
        $this->__quarantined = true;
        $this->__quarantineReasons[] = $reason;
    }

    public function isQuarantined(): bool
    {
        return $this->__quarantined;
    }

    /**
     * @return list<string>
     */
    public function quarantineReasons(): array
    {
        return $this->__quarantineReasons;
    }
}
