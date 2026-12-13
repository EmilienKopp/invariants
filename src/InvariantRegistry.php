<?php

namespace Splitstack\Invariants;

/**
 * Opt-in map of class => invariant method names. When a class has entries,
 * assertInvariants() runs exactly those and skips reflection.
 */
final class InvariantRegistry
{
    /** @var array<class-string, list<string>> */
    private static array $methods = [];

    /**
     * @param  class-string  $className
     */
    public static function register(string $className, string $methodName): void
    {
        if (in_array($methodName, self::$methods[$className] ?? [], true)) {
            return;
        }

        self::$methods[$className][] = $methodName;
    }

    /**
     * @param  class-string  $className
     * @return list<string>|null registered method names, or null if the class has none
     */
    public static function lookup(string $className): ?array
    {
        return self::$methods[$className] ?? null;
    }

    /**
     * @param  class-string  $className
     */
    public static function clear(string $className): void
    {
        unset(self::$methods[$className]);
    }
}
