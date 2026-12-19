<?php

namespace Splitstack\Invariants\Registry;

use InvalidArgumentException;
use Splitstack\Invariants\Invariant;
use Splitstack\Invariants\StateGuard;

/**
 * Process-wide list of discovered invariants and state guards, for inspection
 * and listing. Nothing here enforces a rule.
 */
final class InvariantRegistry
{
    /** @var array<string, RegisteredRule> keyed by "Class::method" */
    private static array $rules = [];

    /**
     * Records a rule. Pass the built definition, or just its class-string when
     * the method can't be called (e.g. it needs a constructed instance).
     *
     * @param  class-string  $className
     * @param  Invariant|StateGuard|class-string  $definition  must name Invariant or a subclass when a class-string
     */
    public static function register(string $className, string $methodName, Invariant|StateGuard|string $definition): void
    {
        if (is_string($definition) && ! is_a($definition, Invariant::class, true)) {
            throw new InvalidArgumentException("[{$definition}] is not an Invariant class.");
        }

        $rule = is_string($definition)
            ? new RegisteredRule($className, $methodName, $definition)
            : new RegisteredRule($className, $methodName, $definition::class, $definition);

        self::$rules[$rule->key()] = $rule;
    }

    /**
     * @return list<RegisteredRule>
     */
    public static function all(): array
    {
        return array_values(self::$rules);
    }

    /**
     * @return list<RegisteredRule>
     */
    public static function forClass(string $className): array
    {
        return array_values(array_filter(
            self::$rules,
            fn (RegisteredRule $rule) => $rule->className === ltrim($className, '\\'),
        ));
    }

    public static function clear(): void
    {
        self::$rules = [];
    }

    /**
     * Scans each directory or namespace and registers what it finds.
     * Call once at boot.
     *
     * @return list<RegisteredRule>
     */
    public static function discoverInvariants(string ...$directoriesOrNamespaces): array
    {
        $scanner = new DiscoveryScanner;

        foreach ($directoriesOrNamespaces as $target) {
            $scanner->scan($target);
        }

        return self::all();
    }
}
