<?php

namespace Splitstack\Invariants\Support;

use Closure;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Splitstack\Invariants\Attributes\InvariantEvent;
use Splitstack\Invariants\HydrationPolicy;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;

/**
 * Static introspection of the invariants and state guards a class declares.
 *
 * Each no-argument method returning {@see Invariant} or {@see StateGuard} is called
 * on an instance built without its constructor, so only the definition is read.
 * Rules are never evaluated and nothing is asserted.
 *
 * ```php
 * foreach (InvariantRegistry::discover(Wallet::class) as $entry) {
 *     echo "{$entry['method']}: {$entry['message']}\n";
 * }
 *
 * InvariantRegistry::list(Wallet::class);
 * // Wallet
 * //   [Invariant]  balanceNonNegative  Strict       touches: balance  "Balance cannot be negative"
 * //   [StateGuard] canWithdraw         Strict       touches: -  "Nothing to withdraw"
 * ```
 *
 * @phpstan-type Discovery array{
 *     method: string,
 *     type: class-string<Invariant>,
 *     message: string,
 *     touches: list<string>,
 *     policy: HydrationPolicy,
 *     default: mixed,
 *     event: array{with: list<string>, class: string|null}|null,
 * }
 */
final class InvariantRegistry
{
    /**
     * @param  class-string  $className
     * @return list<Discovery>
     */
    public static function discover(string $className): array
    {
        $ref = new ReflectionClass($className);
        $instance = null;
        $found = [];

        foreach ($ref->getMethods() as $method) {
            $type = self::declaredType($method);

            if ($type === null) {
                continue;
            }

            $instance ??= $ref->newInstanceWithoutConstructor();

            /** @var Invariant $invariant */
            $invariant = $method->isStatic() ? $method->invoke(null) : $method->invoke($instance);

            $found[] = [
                'method' => $method->getName(),
                'type' => $type,
                'message' => $invariant->message,
                'touches' => $invariant->touches,
                'policy' => $invariant->policy,
                'default' => $invariant->default,
                'event' => self::eventInfo($method, $invariant),
            ];
        }

        return $found;
    }

    /**
     * Prints a readable summary of {@see discover()} for CLI tools.
     *
     * @param  class-string  $className
     */
    public static function list(string $className): void
    {
        $entries = self::discover($className);

        echo $className.PHP_EOL;

        if ($entries === []) {
            echo '  (none)'.PHP_EOL;

            return;
        }

        $methodWidth = max(array_map(fn (array $e): int => strlen($e['method']), $entries));

        foreach ($entries as $entry) {
            $line = sprintf(
                '  %-12s %-'.$methodWidth.'s  %-11s  touches: %s  "%s"',
                '['.(new ReflectionClass($entry['type']))->getShortName().']',
                $entry['method'],
                $entry['policy']->name,
                $entry['touches'] === [] ? '-' : implode(', ', $entry['touches']),
                $entry['message'],
            );

            if ($entry['default'] !== null) {
                $line .= '  default: '.self::describe($entry['default']);
            }

            if ($entry['event'] !== null) {
                $line .= '  event: '.($entry['event']['class'] ?? 'InvariantViolated');
            }

            echo $line.PHP_EOL;
        }
    }

    /**
     * @return class-string<Invariant>|null
     */
    private static function declaredType(ReflectionMethod $method): ?string
    {
        $returnType = $method->getReturnType();

        if (! $returnType instanceof ReflectionNamedType || $method->getNumberOfRequiredParameters() !== 0) {
            return null;
        }

        return match ($returnType->getName()) {
            Invariant::class => Invariant::class,
            StateGuard::class => StateGuard::class,
            default => null,
        };
    }

    /**
     * Merges the method's #[InvariantEvent] with an event set on the invariant itself,
     * which takes precedence when the violation is dispatched.
     *
     * @return array{with: list<string>, class: string|null}|null
     */
    private static function eventInfo(ReflectionMethod $method, Invariant $invariant): ?array
    {
        $declaration = ($method->getAttributes(InvariantEvent::class)[0] ?? null)?->newInstance();

        if ($declaration === null && $invariant->event === null) {
            return null;
        }

        $class = match (true) {
            is_object($invariant->event) => $invariant->event::class,
            is_string($invariant->event) => $invariant->event,
            default => $declaration?->event,
        };

        return [
            'with' => $declaration->with ?? [],
            'class' => $class,
        ];
    }

    private static function describe(mixed $value): string
    {
        return match (true) {
            $value instanceof Closure => 'Closure',
            is_object($value) => $value::class,
            default => var_export($value, true),
        };
    }
}
