<?php

use Splitstack\Invariants\Attributes\InvariantEvent;
use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\HydrationPolicy;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;
use Splitstack\Invariants\Support\InvariantRegistry;

final class RegistryAccount implements EnforcesInvariants
{
    use AssertsInvariants;

    public static int $constructed = 0;

    public static int $evaluated = 0;

    public function __construct(public int $balance = 0, public string $status = 'open')
    {
        self::$constructed++;
    }

    #[InvariantEvent(with: ['balance'])]
    public function balanceNonNegative(): Invariant
    {
        return Invariant::make(
            rule: function ($v) {
                self::$evaluated++;

                return $v >= 0;
            },
            message: 'Balance cannot be negative',
            default: 0,
            touches: ['balance'],
            policy: HydrationPolicy::AutoCorrect,
        );
    }

    protected function statusKnown(): Invariant
    {
        return Invariant::make(
            rule: fn ($v) => in_array($v, ['open', 'closed'], true),
            message: 'Unknown status',
            touches: ['status'],
            policy: HydrationPolicy::Quarantine,
            event: stdClass::class,
        );
    }

    public function canClose(): StateGuard
    {
        return StateGuard::make(rule: fn () => $this->balance === 0, message: 'Balance must be zero');
    }

    public function atLeast(int $bound): Invariant
    {
        return Invariant::make(rule: fn ($v) => $v >= $bound, message: 'Too low', touches: ['balance']);
    }
}

beforeEach(function () {
    RegistryAccount::$constructed = 0;
    RegistryAccount::$evaluated = 0;
});

it('discovers invariants and state guards with their metadata', function () {
    $found = collectByMethod(InvariantRegistry::discover(RegistryAccount::class));

    expect($found)->toHaveKeys(['balanceNonNegative', 'statusKnown', 'canClose'])
        ->and($found)->not->toHaveKey('atLeast')
        ->and($found['balanceNonNegative'])->toMatchArray([
            'type' => Invariant::class,
            'message' => 'Balance cannot be negative',
            'touches' => ['balance'],
            'policy' => HydrationPolicy::AutoCorrect,
            'default' => 0,
            'event' => ['with' => ['balance'], 'class' => null],
        ])
        ->and($found['statusKnown'])->toMatchArray([
            'policy' => HydrationPolicy::Quarantine,
            'event' => ['with' => [], 'class' => stdClass::class],
        ])
        ->and($found['canClose'])->toMatchArray([
            'type' => StateGuard::class,
            'touches' => [],
            'event' => null,
        ]);
});

it('neither constructs the class nor evaluates rules', function () {
    InvariantRegistry::discover(RegistryAccount::class);

    expect(RegistryAccount::$constructed)->toBe(0)
        ->and(RegistryAccount::$evaluated)->toBe(0);
});

it('lists discoveries for the CLI', function () {
    ob_start();
    InvariantRegistry::list(RegistryAccount::class);
    $output = ob_get_clean();

    expect($output)->toContain(RegistryAccount::class)
        ->toContain('[Invariant]')
        ->toContain('[StateGuard]')
        ->toContain('"Balance cannot be negative"')
        ->toContain('default: 0')
        ->toContain('event: stdClass');
});

it('lists a class without invariants as empty', function () {
    ob_start();
    InvariantRegistry::list(stdClass::class);

    expect(ob_get_clean())->toContain('(none)');
});

/**
 * @param  list<array<string, mixed>>  $entries
 * @return array<string, array<string, mixed>>
 */
function collectByMethod(array $entries): array
{
    return array_column($entries, null, 'method');
}
