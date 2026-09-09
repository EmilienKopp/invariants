<?php

namespace Splitstack\Invariants\Exceptions;

use DomainException;
use Throwable;

/**
 * An invariant violation is a permanent domain-rule failure: retrying the same
 * input will not resolve it, so it extends DomainException rather than a
 * runtime error to fit "DomainException = not retryable" handler classification.
 */
final class InvariantViolationException extends DomainException
{
    public function __construct(
        public readonly string $invariant,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct("Invariant [{$invariant}] violated: {$message}", 0, $previous);
    }
}
