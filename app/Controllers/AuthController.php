<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\DatabaseException;
use App\Exceptions\ValidationException;
use App\Services\AuthService;
use App\Validators\Validator;

/**
 * Handles User & Admin Authentication, Registration, Password Reset, and Logout.
 */
final class AuthController extends BaseController
{
    /** @param array<string, string> $params */
    public function showLogin(Request $request, array $params = []): Response
    {
        return $this->render('auth/login', [
            'title' => $this->trans('site.login_title'),
            'isAdminLogin' => false,
            'error' => $this->app->session()->getFlash('error'),
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function login(Request $request, array $params = []): Response
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:1',
        ]);
        if ($validator->fails()) {
            $this->app->session()->flash('error', 'Invalid credentials.');
            return $this->redirectToRoute('login');
        }

        try {
            $user = (new AuthService($this->app))->attemptLogin(
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                $request->ip(),
                $request->userAgent(),
                !empty($request->input('remember'))
            );
        } catch (ValidationException $e) {
            $this->app->session()->flash('error', 'Too many failed attempts. Please try again later.');
            return $this->redirectToRoute('login');
        } catch (DatabaseException $e) {
            $this->logDbIssue('login', $e);
            $this->app->session()->flash('error', $this->dbUnavailableMessage());
            return $this->redirectToRoute('login');
        }

        if ($user === null) {
            $this->app->session()->flash('error', 'Invalid email or password.');
            return $this->redirectToRoute('login');
        }

        return $this->redirectToRoute('dashboard.home');
    }

    /** @param array<string, string> $params */
    public function showRegister(Request $request, array $params = []): Response
    {
        return $this->render('auth/register', [
            'title' => $this->trans('site.register_title'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function register(Request $request, array $params = []): Response
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'password' => 'required|min:8|confirmed',
        ]);
        if ($validator->fails()) {
            $this->app->session()->flash('error', 'Please enter a valid name, email, and matching password (8+ chars).');
            return $this->redirectToRoute('register');
        }

        try {
            (new AuthService($this->app))->register(
                (string) $request->input('full_name', ''),
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                $this->app->translator()->locale(),
                $request->ip(),
                $request->userAgent()
            );
        } catch (ValidationException $e) {
            $first = reset($e->errors());
            $msg = is_array($first) && isset($first[0]) ? $first[0] : 'Registration failed.';
            $this->app->session()->flash('error', $msg);
            return $this->redirectToRoute('register');
        } catch (DatabaseException $e) {
            $this->logDbIssue('register', $e);
            $this->app->session()->flash('error', $this->dbUnavailableMessage());
            return $this->redirectToRoute('register');
        }

        return $this->redirectToRoute('dashboard.home');
    }

    /** @param array<string, string> $params */
    public function logout(Request $request, array $params = []): Response
    {
        (new AuthService($this->app))->logout();
        return $this->redirectToRoute('login');
    }

    /** @param array<string, string> $params */
    public function showForgot(Request $request, array $params = []): Response
    {
        return $this->render('auth/forgot', [
            'title' => $this->trans('site.forgot_password') . ' — QRNova',
            'success' => $this->app->session()->getFlash('success'),
            'resetToken' => $this->app->session()->getFlash('dev_reset_token'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function sendForgot(Request $request, array $params = []): Response
    {
        $email = (string) $request->input('email', '');
        $token = (new AuthService($this->app))->createPasswordResetToken($email);

        // Generic response prevents account enumeration
        $this->app->session()->flash('success', 'If the email exists, a single-use password reset token has been generated. (Configure SMTP on compliant hosting to send emails.)');
        if ($token !== null && (bool) $this->app->config()->get('app.debug', false)) {
            $this->app->session()->flash('dev_reset_token', $token);
        }
        return $this->redirectToRoute('password.forgot');
    }

    /** @param array<string, string> $params */
    public function showReset(Request $request, array $params = []): Response
    {
        return $this->render('auth/reset', [
            'title' => 'Reset Password — QRNova',
            'token' => (string) $request->query('token', ''),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function resetPassword(Request $request, array $params = []): Response
    {
        $token = trim((string) $request->input('token', ''));
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');

        if ($token === '' || $password !== $confirm) {
            $this->app->session()->flash('error', 'Valid token and matching passwords are required.');
            return $this->redirectToRoute('password.reset');
        }

        try {
            $ok = (new AuthService($this->app))->consumePasswordReset($token, $password);
        } catch (ValidationException $e) {
            $this->app->session()->flash('error', 'Password must be at least 8 characters with letters and digits.');
            return $this->redirectToRoute('password.reset');
        }

        if (!$ok) {
            $this->app->session()->flash('error', 'Invalid, expired, or already-used reset token.');
            return $this->redirectToRoute('password.reset');
        }

        $this->app->session()->flash('success', 'Password reset completed. Please sign in with your new password.');
        return $this->redirectToRoute('login');
    }

    /** @param array<string, string> $params */
    public function showAdminLogin(Request $request, array $params = []): Response
    {
        return $this->render('auth/login', [
            'title' => $this->trans('app.admin_title'),
            'isAdminLogin' => true,
            'error' => $this->app->session()->getFlash('error'),
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function adminLogin(Request $request, array $params = []): Response
    {
        try {
            $user = (new AuthService($this->app))->attemptLogin(
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                $request->ip(),
                $request->userAgent(),
                false,
                true
            );
        } catch (ValidationException $e) {
            $this->app->session()->flash('error', 'Too many failed attempts. Please wait.');
            return $this->redirectToRoute('admin.login');
        } catch (DatabaseException $e) {
            $this->logDbIssue('admin_login', $e);
            $this->app->session()->flash('error', $this->dbUnavailableMessage());
            return $this->redirectToRoute('admin.login');
        }

        if ($user === null) {
            $this->app->session()->flash('error', 'Invalid administrator credentials.');
            return $this->redirectToRoute('admin.login');
        }

        if (!empty($user['_mfa_required'])) {
            return $this->redirectToRoute('admin.mfa.verify');
        }

        return $this->redirectToRoute('admin.home');
    }

    /** @param array<string, string> $params */
    public function showMfaVerify(Request $request, array $params = []): Response
    {
        if (!$this->app->session()->has('mfa_pending_user_id')) {
            return $this->redirectToRoute('admin.login');
        }

        return $this->render('auth/mfa_verify', [
            'title' => 'Two-Factor Verification — QRNova Admin',
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/auth');
    }

    /** @param array<string, string> $params */
    public function verifyMfaLogin(Request $request, array $params = []): Response
    {
        $code = (string) $request->input('code', '');
        $user = (new AuthService($this->app))->completePendingMfaLogin($code, $request->ip(), $request->userAgent());
        if ($user === null) {
            $this->app->session()->flash('error', 'Invalid or expired 2FA code.');
            return $this->redirectToRoute('admin.mfa.verify');
        }

        return $this->redirectToRoute('admin.home');
    }

    private function logDbIssue(string $action, DatabaseException $e): void
    {
        $prev = $e->getPrevious();
        $this->app->logger()->error("Auth DB error during {$action}: " . $e->getMessage(), [
            'cause' => $prev !== null ? $prev->getMessage() : null,
        ]);
    }

    private function dbUnavailableMessage(): string
    {
        $locale = $this->app->translator()->locale();
        if ($locale === 'ar') {
            return 'تعذّر الاتصال بقاعدة البيانات حالياً. يرجى التحقق من ملف .env واستيراد schema.sql في الاستضافة، أو مراجعة سجل storage/logs/.';
        }
        if ($locale === 'fr') {
            return 'Base de données temporairement indisponible. Vérifiez le fichier .env et l’import de schema.sql.';
        }
        return 'Database service is temporarily unavailable. Please verify .env credentials and schema.sql import.';
    }
}
