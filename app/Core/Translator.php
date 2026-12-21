<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Multi-language translation loader with dot-notation, interpolation, and fallback.
 */
final class Translator
{
    private string $langPath;
    private string $locale;
    private string $fallbackLocale;
    /** @var array<int, string> */
    private array $supported;
    /** @var array<string, string> */
    private array $directions;
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $loaded = [];

    /**
     * @param array<int, string> $supported
     * @param array<string, string> $directions
     */
    public function __construct(
        string $langPath,
        string $locale = 'ar',
        string $fallbackLocale = 'en',
        array $supported = ['ar', 'fr', 'en'],
        array $directions = ['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr']
    ) {
        $this->langPath = rtrim($langPath, '/\\');
        $this->supported = $supported;
        $this->directions = $directions;
        $this->fallbackLocale = in_array($fallbackLocale, $supported, true) ? $fallbackLocale : 'en';
        $this->locale = in_array($locale, $supported, true) ? $locale : $this->fallbackLocale;
    }

    public function setLocale(string $locale): void
    {
        if (in_array($locale, $this->supported, true)) {
            $this->locale = $locale;
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function fallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    public function direction(): string
    {
        return $this->directions[$this->locale] ?? 'ltr';
    }

    public function isRtl(): bool
    {
        return $this->direction() === 'rtl';
    }

    /**
     * @return array<int, string>
     */
    public function supported(): array
    {
        return $this->supported;
    }

    /**
     * @param array<string, string|int|float> $replace
     */
    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $targetLocale = ($locale !== null && in_array($locale, $this->supported, true))
            ? $locale
            : $this->locale;

        $value = $this->lookup($targetLocale, $key);
        if ($value === null && $targetLocale !== $this->fallbackLocale) {
            $value = $this->lookup($this->fallbackLocale, $key);
        }

        if ($value === null) {
            return $key;
        }

        foreach ($replace as $placeholder => $replacement) {
            $value = str_replace(':' . $placeholder, (string) $replacement, $value);
        }

        return $value;
    }

    private function lookup(string $locale, string $key): ?string
    {
        $parts = explode('.', $key);
        $group = array_shift($parts);
        if ($group === '' || empty($parts)) {
            return null;
        }

        $data = $this->loadGroup($locale, $group);
        $current = $data;

        foreach ($parts as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return is_string($current) ? $current : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadGroup(string $locale, string $group): array
    {
        if (isset($this->loaded[$locale][$group])) {
            return $this->loaded[$locale][$group];
        }

        $safeGroup = preg_replace('/[^a-zA-Z0-9_-]/', '', $group);
        $file = $this->langPath . DIRECTORY_SEPARATOR . $locale . DIRECTORY_SEPARATOR . $safeGroup . '.php';

        $data = [];
        if (is_file($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                $data = $loaded;
            }
        }

        $this->loaded[$locale][$group] = $data;
        return $data;
    }
}
