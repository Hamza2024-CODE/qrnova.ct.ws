<?php

declare(strict_types=1);

namespace App\Core;

/**
 * PHP view renderer supporting layouts, reusable components, and shared view variables.
 */
final class View
{
    private string $viewsPath;
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(string $viewsPath)
    {
        $this->viewsPath = rtrim($viewsPath, '/\\');
    }

    /**
     * @param mixed $value
     */
    public function share(string $key, $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->renderFile($template, array_merge($this->shared, $data));

        if ($layout === null || $layout === '') {
            return $content;
        }

        return $this->renderFile($layout, array_merge($this->shared, $data, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function component(string $name, array $data = []): string
    {
        return $this->renderFile('components/' . ltrim($name, '/'), array_merge($this->shared, $data));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $template, array $data): string
    {
        $normalized = str_replace(['..', '\\'], ['', '/'], ltrim($template, '/'));
        $file = $this->viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized) . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("View template not found: {$normalized}");
        }

        $view = $this;
        extract($data, EXTR_SKIP);

        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    public function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
