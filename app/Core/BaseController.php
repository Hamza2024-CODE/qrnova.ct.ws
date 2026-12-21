<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller providing view rendering, JSON responses, redirects, and helpers.
 */
abstract class BaseController
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], string $layout = 'layouts/public', int $status = 200): Response
    {
        $data = array_merge([
            'locale' => $this->app->translator()->locale(),
            'direction' => $this->app->translator()->direction(),
            'isRtl' => $this->app->translator()->isRtl(),
        ], $data);

        $html = $this->app->view()->render($template, $data, $layout);
        return Response::html($html, $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): Response
    {
        return Response::json($payload, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    /**
     * @param array<string, string|int> $params
     */
    protected function redirectToRoute(string $name, array $params = [], int $status = 302): Response
    {
        return Response::redirect($this->app->router()->route($name, $params), $status);
    }

    /**
     * @param array<string, string|int|float> $replace
     */
    protected function trans(string $key, array $replace = []): string
    {
        return $this->app->translator()->trans($key, $replace);
    }
}
