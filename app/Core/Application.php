<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\MiddlewareInterface;
use App\Services\Storage\StorageManager;
use Throwable;

/**
 * Main QRNova application container and HTTP dispatcher.
 */
final class Application
{
    private string $basePath;
    private Config $config;
    private Router $router;
    private Database $database;
    private Session $session;
    private Logger $logger;
    private Translator $translator;
    private View $view;
    private ErrorHandler $errorHandler;
    private StorageManager $storage;

    /** @var array<string, class-string<MiddlewareInterface>> */
    private array $middlewareAliases = [];

    /** @var array<int, string> */
    private array $globalMiddleware = [];

    public function __construct(string $basePath, bool $memorySession = false)
    {
        $this->basePath = rtrim($basePath, '/\\');

        Env::load($this->basePath . '/.env');
        $this->config = Config::loadFromDirectory($this->basePath . '/config');

        date_default_timezone_set((string) $this->config->get('app.timezone', 'UTC'));

        $this->logger = new Logger(
            (string) $this->config->get('app.logging.path', $this->basePath . '/storage/logs'),
            (string) $this->config->get('app.logging.level', 'warning')
        );

        $this->database = new Database((array) $this->config->get('database', []));
        $this->session = new Session((array) $this->config->get('security.session', []), $memorySession);

        $localeConfig = (array) $this->config->get('app.locale', []);
        $this->translator = new Translator(
            $this->basePath . '/resources/lang',
            (string) ($localeConfig['default'] ?? 'ar'),
            (string) ($localeConfig['fallback'] ?? 'en'),
            (array) ($localeConfig['supported'] ?? ['ar', 'fr', 'en']),
            (array) ($localeConfig['directions'] ?? ['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'])
        );

        $this->view = new View($this->basePath . '/resources/views');
        $this->router = new Router((string) $this->config->get('app.base_path', ''));
        $this->storage = new StorageManager((array) $this->config->get('storage', []));
        $this->errorHandler = new ErrorHandler(
            $this->logger,
            $this->view,
            $this->translator,
            (bool) $this->config->get('app.debug', false)
        );

        $this->shareDefaultViewData();
    }

    /**
     * @param class-string<MiddlewareInterface> $class
     */
    public function registerMiddleware(string $alias, string $class): void
    {
        $this->middlewareAliases[$alias] = $class;
    }

    public function addGlobalMiddleware(string $alias): void
    {
        $this->globalMiddleware[] = $alias;
    }

    public function loadRoutes(string $routeFile): void
    {
        if (!is_file($routeFile)) {
            return;
        }
        $router = $this->router;
        $app = $this;
        require $routeFile;
    }

    public function handle(Request $request): Response
    {
        $this->errorHandler->register();

        try {
            $match = $this->router->match($request);
            $route = $match['route'];
            $params = $match['params'];

            $pipeline = array_merge($this->globalMiddleware, (array) ($route['middleware'] ?? []));

            $destination = function (Request $req) use ($route, $params): Response {
                return $this->dispatch($route['handler'], $req, $params);
            };

            $runner = array_reduce(
                array_reverse($pipeline),
                function (callable $next, string $middlewareSpec): callable {
                    return function (Request $req) use ($next, $middlewareSpec): Response {
                        $instance = $this->resolveMiddleware($middlewareSpec);
                        return $instance->handle($req, $next);
                    };
                },
                $destination
            );

            return $runner($request);
        } catch (Throwable $e) {
            return $this->errorHandler->handle($e, $request);
        }
    }

    /**
     * @param callable|array{0: class-string, 1: string}|string $handler
     * @param array<string, string> $params
     */
    private function dispatch($handler, Request $request, array $params): Response
    {
        if (is_string($handler) && strpos($handler, '@') !== false) {
            [$class, $method] = explode('@', $handler, 2);
            $handler = [$class, $method];
        }

        if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            $class = $handler[0];
            $method = $handler[1];

            if (!class_exists($class)) {
                throw new \RuntimeException("Controller class not found: {$class}");
            }

            $controller = new $class($this);
            if (!method_exists($controller, $method)) {
                throw new \RuntimeException("Controller method not found: {$class}::{$method}");
            }

            $result = $controller->{$method}($request, $params);
        } elseif (is_callable($handler)) {
            $result = $handler($request, $params, $this);
        } else {
            throw new \RuntimeException('Invalid route handler.');
        }

        if ($result instanceof Response) {
            return $result;
        }

        return Response::html((string) $result);
    }

    private function resolveMiddleware(string $spec): MiddlewareInterface
    {
        $parts = explode(':', $spec, 2);
        $alias = $parts[0];
        $argument = $parts[1] ?? null;

        if (!isset($this->middlewareAliases[$alias])) {
            throw new \RuntimeException("Middleware alias not registered: {$alias}");
        }

        $class = $this->middlewareAliases[$alias];
        return new $class($this, $argument);
    }

    private function shareDefaultViewData(): void
    {
        $this->view->share('app', $this);
        $this->view->share('config', $this->config);
        $this->view->share('router', $this->router);
        $this->view->share('translator', $this->translator);
        $this->view->share('session', $this->session);
        $this->view->share('storage', $this->storage);
        $this->view->share('appName', (string) $this->config->get('app.name', 'QRNova'));
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function database(): Database
    {
        return $this->database;
    }

    public function session(): Session
    {
        return $this->session;
    }

    public function logger(): Logger
    {
        return $this->logger;
    }

    public function translator(): Translator
    {
        return $this->translator;
    }

    public function view(): View
    {
        return $this->view;
    }

    public function storage(): StorageManager
    {
        return $this->storage;
    }
}
