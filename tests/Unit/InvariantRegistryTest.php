<?php

use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Exceptions\InvariantViolationException;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\InvariantRegistry;

class RegisteredWallet implements EnforcesInvariants
{
    use AssertsInvariants;

    public function __construct(public int $balance = 0, public string $owner = 'x') {}

    protected function balanceNonNegative(): Invariant
    {
        return Invariant::make(
            rule: fn ($v) => $v >= 0,
            message: 'Balance cannot be negative',
            touches: ['balance'],
        );
    }

    protected function ownerPresent(): Invariant
    {
        return Invariant::make(
            rule: fn ($v) => $v !== '',
            message: 'Owner required',
            touches: ['owner'],
        );
    }
}

beforeEach(fn () => InvariantRegistry::clear(RegisteredWallet::class));
afterEach(fn () => InvariantRegistry::clear(RegisteredWallet::class));

it('returns null for an unregistered class', function () {
    expect(InvariantRegistry::lookup(RegisteredWallet::class))->toBeNull();
});

it('returns registered methods without duplicates', function () {
    InvariantRegistry::register(RegisteredWallet::class, 'balanceNonNegative');
    InvariantRegistry::register(RegisteredWallet::class, 'ownerPresent');
    InvariantRegistry::register(RegisteredWallet::class, 'balanceNonNegative');

    expect(InvariantRegistry::lookup(RegisteredWallet::class))
        ->toBe(['balanceNonNegative', 'ownerPresent']);
});

it('clears a registered class', function () {
    InvariantRegistry::register(RegisteredWallet::class, 'balanceNonNegative');
    InvariantRegistry::clear(RegisteredWallet::class);

    expect(InvariantRegistry::lookup(RegisteredWallet::class))->toBeNull();
});

it('falls back to reflection when the registry is empty', function () {
    (new RegisteredWallet(owner: ''))->assertInvariants();
})->throws(InvariantViolationException::class, 'ownerPresent');

it('runs only registered methods when the class is registered', function () {
    InvariantRegistry::register(RegisteredWallet::class, 'balanceNonNegative');

    (new RegisteredWallet(owner: ''))->assertInvariants();
})->throwsNoExceptions();

it('enforces registered methods', function () {
    InvariantRegistry::register(RegisteredWallet::class, 'balanceNonNegative');

    (new RegisteredWallet(balance: -1))->assertInvariants();
})->throws(InvariantViolationException::class, 'balanceNonNegative');

it('populates the registry from reflection via cacheReflection()', function () {
    $wallet = new RegisteredWallet;

    expect($wallet->cacheReflection())->toBe($wallet)
        ->and(InvariantRegistry::lookup(RegisteredWallet::class))
        ->toEqualCanonicalizing(['balanceNonNegative', 'ownerPresent']);
});

it('keeps assertInvariants() behavior after cacheReflection()', function () {
    (new RegisteredWallet(owner: ''))->cacheReflection()->assertInvariants();
})->throws(InvariantViolationException::class, 'ownerPresent');
