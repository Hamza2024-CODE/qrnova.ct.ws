<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Centralized configuration loader supporting dot-notation access.
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items = [];

    /**
     * @param array<string, mixed> $items
     */
    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public static function loadFromDirectory(string $configDir): self
    {
        $items = [];
        $files = glob(rtrim($configDir, '/\\') . '/*.php');
        if ($files !== false) {
            sort($files);
            foreach ($files as $file) {
                $key = basename($file, '.php');
                $loaded = require $file;
                if (is_array($loaded)) {
                    $items[$key] = $loaded;
                }
            }
        }

        return new self($items);
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        $segments = explode('.', $key);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * @param mixed $value
     */
    public function set(string $key, $value): void
    {
        $segments = explode('.', $key);
        $current = &$this->items;

        while (count($segments) > 1) {
            $segment = array_shift($segments);
            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }
            $current = &$current[$segment];
        }

        $current[array_shift($segments)] = $value;
    }

    public function has(string $key): bool
    {
        $marker = new \stdClass();
        return $this->get($key, $marker) !== $marker;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }
}
