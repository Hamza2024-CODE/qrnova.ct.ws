<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Core\BaseService;
use App\Repositories\BillingRepository;
use App\Repositories\SystemRepository;

/**
 * Idempotent metadata maintenance service compatible with hosts without Cron Jobs (InfinityFree).
 * Invoked explicitly by authorized Super Admin / Admin action only.
 */
final class MaintenanceService extends BaseService
{
    private Application $app;
    private BillingRepository $billing;
    private SystemRepository $system;

    public function __construct(Application $app)
    {
        $this->app = $app;
        $db = $app->database();
        $this->billing = new BillingRepository($db);
        $this->system = new SystemRepository($db);
    }

    /**
     * @return array<string, int>
     */
    public function runAll(int $actorId): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $thirtyDaysAgo = gmdate('Y-m-d H:i:s', time() - (30 * 86400));

        $results = [];

        $results['expire_subscriptions'] = $this->billing->expireOverdueSubscriptions($now);
        $this->system->updateCleanupJob('expire_subscriptions', 'success', $results['expire_subscriptions'], "Checked overdue subscriptions at {$now} UTC.");

        $results['purge_old_login_attempts'] = $this->system->purgeOldLoginAttempts($thirtyDaysAgo);
        $this->system->updateCleanupJob('purge_old_login_attempts', 'success', $results['purge_old_login_attempts'], "Purged login attempts older than {$thirtyDaysAgo} UTC.");

        $results['expire_password_resets'] = $this->system->purgeExpiredPasswordResets($now);
        $this->system->updateCleanupJob('expire_password_resets', 'success', $results['expire_password_resets'], "Purged used/expired reset tokens at {$now} UTC.");

        $results['expire_file_metadata'] = $this->system->expireFileMetadata($now);
        $this->system->updateCleanupJob('expire_file_metadata', 'success', $results['expire_file_metadata'], "Updated expired metadata records at {$now} UTC (no file hosting on InfinityFree).");

        $this->system->logAudit($actorId, 'maintenance.run_all', 'system', null, 'Manual maintenance executed: ' . json_encode($results));
        return $results;
    }
}
