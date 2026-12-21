<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight PSR-4 style autoloader requiring no Composer runtime on the host.
 */
final class Autoloader
{
    /** @var array<string, string> */
    private array $prefixes = [];

    public function addNamespace(string $prefix, string $baseDir): void
    {
        $prefix = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR;
        $this->prefixes[$prefix] = $baseDir;
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    public function loadClass(string $class): bool
    {
        $class = ltrim($class, '\\');

        foreach ($this->prefixes as $prefix => $baseDir) {
            if (strpos($class, $prefix) !== 0) {
                continue;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
                return true;
            }
        }

        return false;
    }
}
