<?php

use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\Registry\DiscoveryScanner;
use Splitstack\Invariants\Registry\InvariantRegistry;
use Splitstack\Invariants\Registry\RegisteredRule;
use Splitstack\Invariants\StateGuard;
use Splitstack\Invariants\Tests\Fixtures\Registry\Ledger;
use Splitstack\Invariants\Tests\Fixtures\Registry\Shipment;

beforeEach(fn () => InvariantRegistry::clear());

/**
 * @return array<string, RegisteredRule>
 */
function rulesByKey(): array
{
    $rules = [];
    foreach (InvariantRegistry::all() as $rule) {
        $rules[$rule->key()] = $rule;
    }

    return $rules;
}

it('registers a definition and lists it per class', function () {
    $definition = Invariant::make(rule: fn () => true, message: 'ok');

    InvariantRegistry::register(Ledger::class, 'custom', $definition);

    expect(InvariantRegistry::forClass(Ledger::class))->toHaveCount(1)
        ->and(InvariantRegistry::forClass(Ledger::class)[0]->definition)->toBe($definition)
        ->and(InvariantRegistry::forClass(Shipment::class))->toBe([]);
});

it('replaces an entry registered twice for the same method', function () {
    InvariantRegistry::register(Ledger::class, 'custom', Invariant::class);
    InvariantRegistry::register(Ledger::class, 'custom', StateGuard::class);

    expect(InvariantRegistry::all())->toHaveCount(1)
        ->and(InvariantRegistry::all()[0]->isGuard())->toBeTrue();
});

it('rejects a class-string that is not an Invariant', function () {
    InvariantRegistry::register(Ledger::class, 'custom', stdClass::class);
})->throws(InvalidArgumentException::class);

it('clears the registry', function () {
    InvariantRegistry::register(Ledger::class, 'custom', Invariant::class);
    InvariantRegistry::clear();

    expect(InvariantRegistry::all())->toBe([]);
});

it('discovers invariants and guards in a directory without constructing classes', function () {
    $registered = (new DiscoveryScanner)->scan(__DIR__.'/../Fixtures/Registry');

    $rules = rulesByKey();

    expect($registered)->toEqualCanonicalizing([Ledger::class, Shipment::class])
        ->and(array_keys($rules))->toEqualCanonicalizing([
            Ledger::class.'::balanceNonNegative',
            Ledger::class.'::canClose',
            Shipment::class.'::knownCarrier',
        ])
        ->and($rules[Ledger::class.'::balanceNonNegative']->definition?->message)->toBe('Balance cannot be negative')
        ->and($rules[Ledger::class.'::balanceNonNegative']->isGuard())->toBeFalse()
        ->and($rules[Ledger::class.'::canClose']->isGuard())->toBeTrue()
        ->and($rules[Ledger::class.'::canClose']->definition)->toBeInstanceOf(StateGuard::class);
});

it('registers the declared type when a rule needs a constructed instance', function () {
    (new DiscoveryScanner)->scan(__DIR__.'/../Fixtures/Registry');

    $rule = rulesByKey()[Shipment::class.'::knownCarrier'];

    expect($rule->definition)->toBeNull()
        ->and($rule->type)->toBe(Invariant::class);
});

it('discovers by namespace through the composer PSR-4 map', function () {
    InvariantRegistry::discoverInvariants('Splitstack\\Invariants\\Tests\\Fixtures\\Registry');

    expect(InvariantRegistry::forClass(Ledger::class))->toHaveCount(2)
        ->and(InvariantRegistry::forClass(Shipment::class))->toHaveCount(1);
});

it('registers from a live instance via the trait', function () {
    (new Shipment('ups'))->registerInvariants();

    expect(InvariantRegistry::forClass(Shipment::class)[0]->definition?->message)->toBe('Carrier required');
});
