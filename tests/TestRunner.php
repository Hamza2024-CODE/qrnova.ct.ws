<?php

declare(strict_types=1);

namespace Tests;

use Throwable;

/**
 * Minimal zero-dependency assertion & test runner compatible with PHP 8.0+.
 */
final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var array<int, string> */
    private array $failures = [];

    public function test(string $name, callable $callback): void
    {
        try {
            $callback($this);
            $this->passed++;
            echo "[PASS] {$name}\n";
        } catch (Throwable $e) {
            $this->failed++;
            $msg = "[FAIL] {$name}: {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})";
            $this->failures[] = $msg;
            echo $msg . "\n";
        }
    }

    public function assertTrue(bool $condition, string $message = 'Expected true.'): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    public function assertFalse(bool $condition, string $message = 'Expected false.'): void
    {
        if ($condition) {
            throw new \RuntimeException($message);
        }
    }

    /**
     * @param mixed $expected
     * @param mixed $actual
     */
    public function assertSame($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $detail = $message !== '' ? $message . ' ' : '';
            throw new \RuntimeException(
                $detail . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
            );
        }
    }

    public function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (strpos($haystack, $needle) === false) {
            $detail = $message !== '' ? $message . ' ' : '';
            throw new \RuntimeException($detail . "Expected string to contain '{$needle}'.");
        }
    }

    public function assertThrows(string $expectedClass, callable $callback, string $message = ''): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            if ($e instanceof $expectedClass) {
                return;
            }
            throw new \RuntimeException("Expected {$expectedClass}, got " . get_class($e) . ': ' . $e->getMessage());
        }

        $detail = $message !== '' ? $message . ' ' : '';
        throw new \RuntimeException($detail . "Expected exception {$expectedClass} was not thrown.");
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "\n========================================\n";
        echo "Tests run: {$total} | Passed: {$this->passed} | Failed: {$this->failed}\n";
        echo "========================================\n";
        return $this->failed === 0 ? 0 : 1;
    }
}
