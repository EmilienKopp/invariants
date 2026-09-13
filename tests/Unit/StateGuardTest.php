<?php

use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Exceptions\InvalidInvariantDefinitionException;
use Splitstack\Invariants\Exceptions\StrictViolationException;
use Splitstack\Invariants\HydrationPolicy;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;
use Splitstack\Invariants\Support\InvariantReflector;

/**
 * Domain-specific exception to prove it is thrown verbatim.
 */
class OverdrawnException extends DomainException {}

class Wallet implements EnforcesInvariants
{
    use AssertsInvariants;

    public function __construct(public int $balance = 0) {}

    public function balanceNonNegative(): Invariant
    {
        return Invariant::make(
            rule: fn ($v) => $v >= 0,
            message: 'Balance cannot be negative',
            touches: ['balance'],
        );
    }

    // Return type StateGuard: must NOT be auto-discovered by assertInvariants().
    public function canWithdraw(): StateGuard
    {
        return StateGuard::make(
            rule: fn () => $this->balance > 0,
            message: 'Nothing to withdraw',
        );
    }
}

it('reports holds() true when a touchless rule passes', function () {
    expect(Invariant::make(rule: fn () => true, message: 'ok')->holds())->toBeTrue();
});

it('reports holds() false when a touchless rule fails', function () {
    expect(Invariant::make(rule: fn () => false, message: 'nope')->holds())->toBeFalse();
});

it('evaluates holds() against a subject for a touched rule', function () {
    $inv = Invariant::make(rule: fn ($v) => $v >= 0, message: 'neg', touches: ['balance']);

    expect($inv->holds(new Wallet(5)))->toBeTrue()
        ->and($inv->holds(new Wallet(-1)))->toBeFalse();
});

it('failure() returns a StrictViolationException by default', function () {
    $failure = Invariant::make(rule: fn () => false, message: 'boom')->failure();

    expect($failure)->toBeInstanceOf(StrictViolationException::class)
        ->and($failure->getMessage())->toBe('boom');
});

it('failure() returns the supplied domain exception verbatim', function () {
    $custom = new OverdrawnException('overdrawn');
    $failure = Invariant::make(rule: fn () => false, message: 'ignored', exception: $custom)->failure();

    expect($failure)->toBe($custom);
});

it('throws the supplied exception verbatim on a Strict violation', function () {
    Invariant::make(rule: fn () => false, message: 'ignored', exception: new OverdrawnException('overdrawn'))->assert();
})->throws(OverdrawnException::class, 'overdrawn');

it('StateGuard::make() returns a StateGuard instance', function () {
    expect(StateGuard::make(rule: fn () => true, message: 'x'))->toBeInstanceOf(StateGuard::class);
});

it('StateGuard checks() aliases holds()', function () {
    expect(StateGuard::make(rule: fn () => true, message: 'x')->checks())->toBeTrue()
        ->and(StateGuard::make(rule: fn () => false, message: 'x')->checks())->toBeFalse();
});

it('does not auto-discover StateGuard-typed methods', function () {
    expect(InvariantReflector::scan(new Wallet))->not->toHaveKey('canWithdraw')
        ->and(InvariantReflector::scan(new Wallet))->toHaveKey('balanceNonNegative');
});

it('assertInvariants() ignores StateGuard methods and still enforces invariants', function () {
    (new Wallet(balance: 10))->assertInvariants();
})->throwsNoExceptions();

it('auto-corrects a failing StateGuard rule', function () {
    $c = new class implements EnforcesInvariants
    {
        use AssertsInvariants;

        public int $balance = -1;

        public function balanceNonNegative(): StateGuard
        {
            return StateGuard::make(
                rule: fn ($v) => $v >= 0,
                message: 'Balance cannot be negative',
                policy: HydrationPolicy::AutoCorrect,
                default: 0,
                touches: ['balance']
            );
        }

        public function substractFunds($int): void
        {
            $this->balance -= $int;
            $this->balanceNonNegative()->assert($this);
        }

        public function addFunds($int): void
        {
            $this->balance += $int;
            $this->balanceNonNegative()->assert($this);
        }
    };

    $c->assertInvariants(); // Should not throw, no-op on state guard
    expect(fn () => $c->balanceNonNegative()->assert($c))->not->toThrow(StrictViolationException::class); // Should not throw due to auto-correction
    expect($c->balance)->toBe(0); // Should be auto-corrected to 0

    expect(fn () => $c->addFunds(10))->not->toThrow(StrictViolationException::class); // Should not throw due to auto-correction
    expect(fn () => $c->substractFunds(20))->not->toThrow(StrictViolationException::class); // Should not throw due to auto-correction
    expect($c->balance)->toBe(0); // Should be auto-corrected to 0 after subtraction
});

it('can auto-correct without a subject when $default is a closure', function () {
    $c = new class implements EnforcesInvariants
    {
        use AssertsInvariants;

        public int $balance = -1;

        public function balanceNonNegative(): StateGuard
        {
            return StateGuard::make(
                rule: fn () => $this->balance >= 0,
                message: 'Balance cannot be negative',
                policy: HydrationPolicy::AutoCorrect,
                default: fn () => $this->balance = 0,
            );
        }

        public function substractFunds($int): void
        {
            $this->balance -= $int;
            $this->balanceNonNegative()->assert($this);
        }

        public function addFunds($int): void
        {
            $this->balance += $int;
            $this->balanceNonNegative()->assert($this);
        }
    };

    $c->balanceNonNegative()->assert(); // Should auto-correct without a subject
    expect($c->balance)->toBe(0); // Should be auto-corrected to 0
});

it('rejects a Closure default combined with touches', function () {
    Invariant::make(
        rule: fn ($v) => $v >= 0,
        message: 'Balance cannot be negative',
        policy: HydrationPolicy::AutoCorrect,
        default: fn () => 0,
        touches: ['balance'],
    );
})->throws(InvalidInvariantDefinitionException::class);

it('rejects a Closure default combined with touches on a non-AutoCorrect policy', function () {
    Invariant::make(
        rule: fn ($v) => $v >= 0,
        message: 'Balance cannot be negative',
        default: fn () => 0,
        touches: ['balance'],
    );
})->throws(InvalidInvariantDefinitionException::class);
