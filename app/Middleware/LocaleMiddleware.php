<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;

/**
 * Resolves active locale from query string, session, or default config.
 */
final class LocaleMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        $translator = $this->app->translator();
        $session = $this->app->session();
        $supported = $translator->supported();

        $requested = $request->query('lang');
        if (is_string($requested) && in_array($requested, $supported, true)) {
            $session->set('locale', $requested);
            $translator->setLocale($requested);
        } elseif ($session->has('locale')) {
            $saved = (string) $session->get('locale');
            if (in_array($saved, $supported, true)) {
                $translator->setLocale($saved);
            }
        }

        $request->setAttribute('locale', $translator->locale());
        $request->setAttribute('direction', $translator->direction());

        return $next($request);
    }
}
