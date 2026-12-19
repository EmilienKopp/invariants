<?php

namespace Splitstack\Invariants\Registry;

use Composer\Autoload\ClassLoader;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use SplFileInfo;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;
use Throwable;

/**
 * Finds classes implementing {@see EnforcesInvariants} and registers every
 * no-argument method returning {@see Invariant} or a subclass (e.g. StateGuard).
 *
 * Classes are never constructed. Each definition is built on an instance made
 * without its constructor; if that fails, only the declared type is registered.
 */
final class DiscoveryScanner
{
    /**
     * @param  string  $directoryOrNamespace  a filesystem path, or a namespace prefix like "App\Domain"
     * @return list<class-string> the classes that were registered
     */
    public function scan(string $directoryOrNamespace): array
    {
        $classes = is_dir($directoryOrNamespace)
            ? $this->classesInDirectory($directoryOrNamespace)
            : $this->classesInNamespace($directoryOrNamespace);

        $registered = [];

        foreach (array_unique($classes) as $class) {
            if ($this->scanClass($class)) {
                $registered[] = $class;
            }
        }

        return $registered;
    }

    /**
     * Registers the rules declared on one class.
     *
     * @return bool false when the class does not implement EnforcesInvariants
     */
    public function scanClass(string $class, ?EnforcesInvariants $instance = null): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        $ref = new ReflectionClass($class);

        if (! $ref->implementsInterface(EnforcesInvariants::class)) {
            return false;
        }

        foreach ($this->ruleMethods($ref) as $method => $type) {
            InvariantRegistry::register($ref->getName(), $method, $this->resolve($ref, $method, $instance) ?? $type);
        }

        return true;
    }

    /**
     * @param  ReflectionClass<object>  $ref
     * @return array<string, class-string<Invariant>> method name => declared return type
     */
    private function ruleMethods(ReflectionClass $ref): array
    {
        $methods = [];

        foreach ($ref->getMethods() as $method) {
            $returnType = $method->getReturnType();

            if (! $returnType instanceof ReflectionNamedType || $returnType->isBuiltin()) {
                continue;
            }

            $type = $returnType->getName();

            if ($method->getNumberOfRequiredParameters() === 0 && is_a($type, Invariant::class, true)) {
                $methods[$method->getName()] = $type;
            }
        }

        return $methods;
    }

    /**
     * @param  ReflectionClass<object>  $ref
     */
    private function resolve(ReflectionClass $ref, string $method, ?object $instance): ?Invariant
    {
        $reflectionMethod = new ReflectionMethod($ref->getName(), $method);

        try {
            if ($reflectionMethod->isStatic()) {
                $definition = $reflectionMethod->invoke(null);
            } elseif ($instance !== null) {
                $definition = $reflectionMethod->invoke($instance);
            } elseif ($ref->isInstantiable() && ! $ref->isEnum()) {
                $definition = $reflectionMethod->invoke($ref->newInstanceWithoutConstructor());
            } else {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        return $definition instanceof Invariant ? $definition : null;
    }

    /**
     * @return list<string>
     */
    private function classesInDirectory(string $directory): array
    {
        $classes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                array_push($classes, ...$this->classesInFile($file->getPathname()));
            }
        }

        return $classes;
    }

    /**
     * Reads class names from a file's tokens without including it.
     *
     * @return list<string>
     */
    private function classesInFile(string $path): array
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize((string) file_get_contents($path)),
            fn (PhpToken $token) => ! $token->isIgnorable(),
        ));

        $namespace = '';
        $classes = [];

        foreach ($tokens as $i => $token) {
            if ($token->is(T_NAMESPACE) && isset($tokens[$i + 1]) && $tokens[$i + 1]->is([T_STRING, T_NAME_QUALIFIED])) {
                $namespace = $tokens[$i + 1]->text.'\\';
            }

            $previous = $tokens[$i - 1] ?? null;

            if ($token->is(T_CLASS) && ! $previous?->is([T_DOUBLE_COLON, T_NEW]) && isset($tokens[$i + 1]) && $tokens[$i + 1]->is(T_STRING)) {
                $classes[] = $namespace.$tokens[$i + 1]->text;
            }
        }

        return $classes;
    }

    /**
     * Loaded classes under the prefix, plus any found in the PSR-4 directories
     * Composer maps to it.
     *
     * @return list<string>
     */
    private function classesInNamespace(string $namespace): array
    {
        $prefix = trim($namespace, '\\').'\\';

        $classes = array_values(array_filter(
            get_declared_classes(),
            fn (string $class) => str_starts_with($class, $prefix),
        ));

        foreach ($this->psr4Directories($prefix) as $directory) {
            array_push($classes, ...$this->classesInDirectory($directory));
        }

        return array_values(array_filter($classes, fn (string $class) => str_starts_with($class, $prefix)));
    }

    /**
     * @return list<string>
     */
    private function psr4Directories(string $prefix): array
    {
        if (! class_exists(ClassLoader::class, false)) {
            return [];
        }

        $directories = [];

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $mapped => $paths) {
                if (str_starts_with($prefix, $mapped)) {
                    $sub = str_replace('\\', DIRECTORY_SEPARATOR, substr($prefix, strlen($mapped)));
                    $candidates = array_map(fn (string $path) => rtrim($path, '/\\').DIRECTORY_SEPARATOR.$sub, $paths);
                } elseif (str_starts_with($mapped, $prefix)) {
                    $candidates = $paths;
                } else {
                    continue;
                }

                array_push($directories, ...array_filter($candidates, 'is_dir'));
            }
        }

        return array_values(array_unique($directories));
    }
}
