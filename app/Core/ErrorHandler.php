<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use Throwable;

/**
 * Centralized error and exception handler hiding internal details in production.
 */
final class ErrorHandler
{
    private Logger $logger;
    private View $view;
    private Translator $translator;
    private bool $debug;

    public function __construct(Logger $logger, View $view, Translator $translator, bool $debug = false)
    {
        $this->logger = $logger;
        $this->view = $view;
        $this->translator = $translator;
        $this->debug = $debug;
    }

    public function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $this->debug ? '1' : '0');
        ini_set('log_errors', '1');

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public function handle(Throwable $exception, Request $request): Response
    {
        $status = $exception instanceof HttpException ? $exception->statusCode() : 500;
        $message = $this->resolveMessage($exception, $status);

        if ($status >= 500) {
            $context = [
                'exception' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'path' => $request->path(),
                'method' => $request->method(),
            ];
            $prev = $exception->getPrevious();
            if ($prev !== null) {
                $context['cause_class'] = get_class($prev);
                $context['cause'] = $prev->getMessage();
            }
            $this->logger->error($exception->getMessage(), $context);
        } else {
            $this->logger->warning($exception->getMessage(), [
                'status' => $status,
                'path' => $request->path(),
                'method' => $request->method(),
            ]);
        }

        if ($request->expectsJson()) {
            $payload = [
                'error' => true,
                'status' => $status,
                'message' => $message,
            ];
            if ($this->debug) {
                $payload['debug'] = [
                    'exception' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ];
            }
            return Response::json($payload, $status);
        }

        try {
            $html = $this->view->render('public/error', [
                'title' => $this->translator->trans('app.error_title', ['code' => (string) $status]),
                'status' => $status,
                'message' => $message,
                'debugDetail' => $this->debug ? $exception->getMessage() : null,
                'debugTrace' => $this->debug ? $exception->getTraceAsString() : null,
            ], 'layouts/public');
            return Response::html($html, $status);
        } catch (Throwable $renderError) {
            $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return Response::html("<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\"><title>Error {$status}</title></head><body><h1>Error {$status}</h1><p>{$safeMessage}</p></body></html>", $status);
        }
    }

    private function resolveMessage(Throwable $exception, int $status): string
    {
        if ($exception instanceof HttpException && $status < 500) {
            return $exception->getMessage();
        }

        if ($this->debug) {
            return $exception->getMessage();
        }

        if ($status === 404) {
            return $this->translator->trans('app.not_found');
        }
        if ($status === 403) {
            return $this->translator->trans('app.forbidden');
        }

        return $this->translator->trans('app.server_error');
    }
}
