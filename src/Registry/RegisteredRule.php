<?php

namespace Splitstack\Invariants\Registry;

use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;

/**
 * One discovered rule: where it is declared, its declared type, and the
 * built definition when it could be resolved.
 */
final readonly class RegisteredRule
{
    /**
     * @param  class-string  $className
     * @param  class-string<Invariant>  $type
     * @param  Invariant|null  $definition  null when the method could not be called without a constructed instance
     */
    public function __construct(
        public string $className,
        public string $methodName,
        public string $type,
        public ?Invariant $definition = null,
    ) {}

    public function isGuard(): bool
    {
        return is_a($this->type, StateGuard::class, true);
    }

    public function key(): string
    {
        return $this->className.'::'.$this->methodName;
    }
}
