<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Core\BaseService;

/**
 * Reports factual runtime status and hosting capability boundaries.
 */
final class HealthService extends BaseService
{
    private Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $storageReport = $this->app->storage()->capabilityReport();

        return [
            'app' => (string) $this->app->config()->get('app.name', 'QRNova'),
            'version' => (string) $this->app->config()->get('app.version', '0.1.0-phase1'),
            'phase' => 'Phase 01 — System Architecture & Project Foundation',
            'php_version' => PHP_VERSION,
            'timezone' => date_default_timezone_get(),
            'locale' => $this->app->translator()->locale(),
            'direction' => $this->app->translator()->direction(),
            'extensions' => [
                'pdo' => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring' => extension_loaded('mbstring'),
                'json' => extension_loaded('json'),
                'openssl' => extension_loaded('openssl'),
                'gd' => extension_loaded('gd'),
            ],
            'storage' => $storageReport,
            'database_connected' => $this->app->database()->isConnected(),
        ];
    }
}
