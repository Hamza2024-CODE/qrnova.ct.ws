<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Core\BaseService;
use App\Exceptions\ValidationException;
use App\Helpers\SecretCipher;
use App\Helpers\Security;
use App\Helpers\Totp;
use App\Helpers\Uuid;
use App\Repositories\BillingRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;

/**
 * Complete Authentication, Session, Password Reset, Throttling, MFA & Audit Service (Phase 05).
 */
final class AuthService extends BaseService
{
    private Application $app;
    private UserRepository $users;
    private BillingRepository $billing;
    private SystemRepository $system;

    public function __construct(Application $app)
    {
        $this->app = $app;
        $db = $app->database();
        $this->users = new UserRepository($db);
        $this->billing = new BillingRepository($db);
        $this->system = new SystemRepository($db);
    }

    /**
     * @return array<string, mixed>
     */
    public function register(string $fullName, string $email, string $password, string $locale, string $ip, string $userAgent): array
    {
        $email = strtolower(trim($email));
        $minLen = (int) $this->app->config()->get('security.password.min_length', 8);

        if (!Security::isStrongPassword($password, $minLen)) {
            throw new ValidationException(['password' => ["Password must be at least {$minLen} characters and contain letters and numbers."]]);
        }

        if ($this->users->findByEmail($email) !== null) {
            throw new ValidationException(['email' => ['Unable to complete registration with this email address.']]);
        }

        $salt = (string) $this->app->config()->get('app.key', 'qrnova');
        $ipHash = Security::hashIp($ip, $salt);

        $userId = $this->app->database()->transaction(function () use ($fullName, $email, $password, $locale, $ipHash, $userAgent): int {
            $roleId = $this->users->roleIdBySlug('free_user');
            $uuid = Uuid::v4();

            $id = $this->users->create([
                'public_uuid' => $uuid,
                'role_id' => $roleId,
                'full_name' => trim($fullName),
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'locale' => in_array($locale, ['ar', 'fr', 'en'], true) ? $locale : 'ar',
                'theme' => 'light',
                'status' => 'active',
            ]);

            $freePlan = $this->billing->findPlanBySlug('free');
            if ($freePlan !== null) {
                $this->billing->createSubscription($id, (int) $freePlan['id'], 'active', gmdate('Y-m-d H:i:s'), null);
                $this->billing->upsertQuota($id, (int) $freePlan['storage_limit_bytes']);
            } else {
                $this->billing->upsertQuota($id, 104857600);
            }

            $this->system->notify($id, 'welcome', 'Welcome to QRNova', 'Your account is ready. You can start generating real QR codes and barcodes immediately.');
            $this->system->logActivity($id, 'account_created', 'Account registered on Free plan.');
            $this->system->logAudit($id, 'user.register', 'user', $uuid, 'New user registered.', $ipHash, $userAgent);
            return $id;
        });

        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new \RuntimeException('Failed to load created user.');
        }

        $this->establishSession($user, $ip, $userAgent, false);
        return $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function attemptLogin(string $email, string $password, string $ip, string $userAgent, bool $remember = false, bool $adminOnly = false): ?array
    {
        $email = strtolower(trim($email));
        $salt = (string) $this->app->config()->get('app.key', 'qrnova');
        $ipHash = Security::hashIp($ip, $salt);

        $maxAttempts = (int) $this->app->config()->get('security.auth.max_login_attempts', 5);
        $lockoutMinutes = (int) $this->app->config()->get('security.auth.lockout_minutes', 15);
        $since = gmdate('Y-m-d H:i:s', time() - ($lockoutMinutes * 60));

        if ($this->users->countRecentFailedAttempts($email, $ipHash, $since) >= $maxAttempts) {
            $this->system->logAudit(null, 'auth.throttled', 'auth', null, 'Login throttled due to excessive attempts.', $ipHash, $userAgent);
            throw new ValidationException(['email' => ['Too many failed login attempts. Please wait and try again.']]);
        }

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->users->recordLoginAttempt($email, $ipHash, false);
            $this->system->logAudit(null, 'auth.failed', 'auth', null, 'Failed login attempt.', $ipHash, $userAgent);
            return null;
        }

        if ((string) $user['status'] !== 'active') {
            $this->users->recordLoginAttempt($email, $ipHash, false);
            $this->system->logAudit((int) $user['id'], 'auth.blocked_status', 'user', (string) $user['public_uuid'], 'Login blocked due to status: ' . $user['status'], $ipHash, $userAgent);
            return null;
        }

        if ($adminOnly && !in_array((string) $user['role_slug'], ['super_admin', 'admin', 'support_agent'], true)) {
            $this->users->recordLoginAttempt($email, $ipHash, false);
            $this->system->logAudit((int) $user['id'], 'admin.unauthorized_login', 'user', (string) $user['public_uuid'], 'Non-admin attempted admin login.', $ipHash, $userAgent);
            return null;
        }

        $this->users->recordLoginAttempt($email, $ipHash, true);

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        // Enforce mandatory second-step TOTP challenge for admin logins with MFA enabled
        if ($adminOnly && !empty($user['mfa_enabled']) && !empty($user['mfa_secret'])) {
            $session = $this->app->session();
            $session->regenerate(true);
            $session->set('mfa_pending_user_id', (int) $user['id']);
            $session->set('mfa_pending_expires_at', time() + 300);
            $this->system->logAudit((int) $user['id'], 'admin.mfa_challenge', 'user', (string) $user['public_uuid'], 'MFA challenge issued.');
            return array_merge($user, ['_mfa_required' => true]);
        }

        $this->users->touchLastLogin((int) $user['id']);
        $this->establishSession($user, $ip, $userAgent, $remember, $adminOnly);
        $this->system->logActivity((int) $user['id'], 'login', $adminOnly ? 'Signed in to Admin Panel.' : 'Signed in to account.');
        $this->system->logAudit((int) $user['id'], $adminOnly ? 'admin.login' : 'user.login', 'user', (string) $user['public_uuid'], 'Successful login.', $ipHash, $userAgent);

        return $user;
    }

    /**
     * Completes a pending admin MFA login using either a 6-digit TOTP code or a single-use recovery code.
     *
     * @return array<string, mixed>|null
     */
    public function completePendingMfaLogin(string $code, string $ip, string $userAgent): ?array
    {
        $session = $this->app->session();
        $pendingId = (int) $session->get('mfa_pending_user_id', 0);
        $expiresAt = (int) $session->get('mfa_pending_expires_at', 0);

        if ($pendingId <= 0 || $expiresAt < time()) {
            $session->remove('mfa_pending_user_id');
            $session->remove('mfa_pending_expires_at');
            return null;
        }

        $user = $this->users->findById($pendingId);
        if ($user === null || empty($user['mfa_secret'])) {
            return null;
        }

        $normalized = strtoupper(trim($code));
        $appKey = $this->mfaAppKey();
        $plainSecret = SecretCipher::decrypt((string) $user['mfa_secret'], $appKey);
        $verified = Totp::verify($plainSecret, $normalized);

        if (!$verified && !empty($user['mfa_recovery_codes'])) {
            $hashes = json_decode((string) $user['mfa_recovery_codes'], true);
            if (is_array($hashes)) {
                foreach ($hashes as $idx => $hash) {
                    if (is_string($hash) && password_verify($normalized, $hash)) {
                        $verified = true;
                        unset($hashes[$idx]);
                        $encryptedSecret = SecretCipher::isEncrypted((string) $user['mfa_secret'])
                            ? (string) $user['mfa_secret']
                            : SecretCipher::encrypt($plainSecret, $appKey);
                        $this->users->enableMfa($pendingId, $encryptedSecret, (string) json_encode(array_values($hashes)));
                        $this->system->logAudit($pendingId, 'admin.mfa_recovery_used', 'user', (string) $user['public_uuid'], 'Single-use recovery code consumed.');
                        break;
                    }
                }
            }
        }

        if (!$verified) {
            $this->system->logAudit($pendingId, 'admin.mfa_failed', 'user', (string) $user['public_uuid'], 'Invalid MFA code entered.');
            return null;
        }

        // Automatically upgrade any legacy plaintext mfa_secret to AES-256-GCM upon successful login
        if (!SecretCipher::isEncrypted((string) $user['mfa_secret'])) {
            $this->users->enableMfa(
                $pendingId,
                SecretCipher::encrypt($plainSecret, $appKey),
                (string) ($user['mfa_recovery_codes'] ?? '[]')
            );
            $this->system->logAudit($pendingId, 'mfa.secret_migrated', 'user', (string) $user['public_uuid'], 'Legacy plaintext MFA secret encrypted.');
        }

        $session->remove('mfa_pending_user_id');
        $session->remove('mfa_pending_expires_at');
        $this->users->touchLastLogin($pendingId);
        $this->establishSession($user, $ip, $userAgent, false, true);
        $this->system->logAudit($pendingId, 'admin.login_mfa', 'user', (string) $user['public_uuid'], 'Admin signed in with MFA.');
        return $user;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function establishSession(array $user, string $ip, string $userAgent, bool $remember = false, bool $isAdmin = false): void
    {
        $session = $this->app->session();
        $session->regenerate(true);

        $session->set('auth_user_id', (int) $user['id']);
        $session->set('auth_user_uuid', (string) $user['public_uuid']);
        $session->set('auth_user_role', (string) $user['role_slug']);
        $session->set('auth_user_name', (string) $user['full_name']);
        $session->set('auth_user_email', (string) $user['email']);
        $session->set('locale', (string) ($user['locale'] ?? 'ar'));

        if ($isAdmin || in_array((string) $user['role_slug'], ['super_admin', 'admin', 'support_agent'], true)) {
            $session->set('admin_last_activity', time());
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = Security::hashToken($plainToken);
        $salt = (string) $this->app->config()->get('app.key', 'qrnova');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($remember ? 86400 * 30 : 7200));

        $this->users->createSession(
            (int) $user['id'],
            $tokenHash,
            $remember ? 'remember_me' : ($isAdmin ? 'admin' : 'web'),
            Security::hashIp($ip, $salt),
            $userAgent,
            $expiresAt
        );
        $session->set('db_session_token_hash', $tokenHash);
    }

    public function logout(): void
    {
        $session = $this->app->session();
        $tokenHash = (string) $session->get('db_session_token_hash', '');
        $userId = $session->get('auth_user_id');

        if ($tokenHash !== '') {
            $this->users->deleteSessionByTokenHash($tokenHash);
        }
        if ($userId !== null) {
            $this->system->logAudit((int) $userId, 'user.logout', 'user', (string) $session->get('auth_user_uuid', ''), 'User signed out.');
        }

        $session->destroy();
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            // Avoid account enumeration
            return null;
        }

        $plain = bin2hex(random_bytes(32));
        $hash = Security::hashToken($plain);
        $expires = gmdate('Y-m-d H:i:s', time() + 3600);
        $this->users->createPasswordReset((int) $user['id'], $hash, $expires);
        $this->system->logAudit((int) $user['id'], 'password_reset.requested', 'user', (string) $user['public_uuid'], 'Password reset token issued.');
        return $plain;
    }

    public function consumePasswordReset(string $plainToken, string $newPassword): bool
    {
        $minLen = (int) $this->app->config()->get('security.password.min_length', 8);
        if (!Security::isStrongPassword($newPassword, $minLen)) {
            throw new ValidationException(['password' => ["Password must be at least {$minLen} characters with letters and numbers."]]);
        }

        $row = $this->users->findValidPasswordReset(Security::hashToken($plainToken));
        if ($row === null) {
            return false;
        }

        $this->app->database()->transaction(function () use ($row, $newPassword): void {
            $this->users->updatePassword((int) $row['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
            $this->users->markPasswordResetUsed((int) $row['id']);
            $this->system->logAudit((int) $row['user_id'], 'password_reset.completed', 'user', null, 'Password changed via single-use reset token.');
        });

        return true;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $user = $this->users->findById($userId);
        if ($user === null || !password_verify($currentPassword, (string) $user['password_hash'])) {
            return false;
        }

        $minLen = (int) $this->app->config()->get('security.password.min_length', 8);
        if (!Security::isStrongPassword($newPassword, $minLen)) {
            throw new ValidationException(['new_password' => ["Password must be at least {$minLen} characters with letters and numbers."]]);
        }

        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        $this->system->logActivity($userId, 'password_changed', 'Account password updated.');
        $this->system->logAudit($userId, 'user.password_change', 'user', (string) $user['public_uuid'], 'Password updated by user.');
        return true;
    }

    /**
     * @return array{secret: string, recovery_codes: array<int, string>}
     */
    public function setupMfa(int $userId): array
    {
        $secret = Totp::generateSecret();
        $encryptedSecret = SecretCipher::encrypt($secret, $this->mfaAppKey());
        $recovery = Totp::generateRecoveryCodes(8);
        $hashedRecovery = array_map(static fn (string $c): string => password_hash($c, PASSWORD_DEFAULT), $recovery);

        $this->users->enableMfa($userId, $encryptedSecret, (string) json_encode($hashedRecovery));
        $this->system->logAudit($userId, 'mfa.enabled', 'user', null, 'TOTP MFA enabled (secret encrypted AES-256-GCM).');

        return ['secret' => $secret, 'recovery_codes' => $recovery];
    }

    public function verifyMfaCode(int $userId, string $code): bool
    {
        $user = $this->users->findById($userId);
        if ($user === null || empty($user['mfa_enabled']) || empty($user['mfa_secret'])) {
            return false;
        }
        $plainSecret = SecretCipher::decrypt((string) $user['mfa_secret'], $this->mfaAppKey());
        return Totp::verify($plainSecret, $code);
    }

    private function mfaAppKey(): string
    {
        $configured = trim((string) $this->app->config()->get('app.key', ''));
        if ($configured !== '') {
            return $configured;
        }
        // Only for unconfigured local/test runs — production MUST set APP_KEY in .env
        if (strtolower((string) $this->app->config()->get('app.env', 'production')) !== 'production') {
            return 'dev-local-ephemeral-key-do-not-use-in-prod';
        }
        throw new \RuntimeException('APP_KEY is required in production to protect MFA secrets.');
    }

    public function hasPermission(string $permission): bool
    {
        $role = (string) $this->app->session()->get('auth_user_role', '');
        $roleMap = (array) $this->app->config()->get('permissions.role_permissions', []);
        $granted = (array) ($roleMap[$role] ?? []);
        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }
}
