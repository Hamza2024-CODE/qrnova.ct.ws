<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight base data model supporting array hydration and attribute filtering.
 */
abstract class BaseModel
{
    /** @var array<string, mixed> */
    protected array $attributes = [];

    /** @var array<int, string> */
    protected array $hidden = [];

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[(string) $key] = $value;
        }
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = $this->attributes;
        foreach ($this->hidden as $key) {
            unset($data[$key]);
        }
        return $data;
    }
}
