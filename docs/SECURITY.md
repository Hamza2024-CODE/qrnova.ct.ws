# QRNova — Security Architecture (Phase 01)

## Implemented Controls
1. **PDO Prepared Statements Only:** `App\Core\Database` enforces `PDO::ATTR_EMULATE_PREPARES => false` and `PDO::ERRMODE_EXCEPTION`.
2. **XSS Output Escaping:** Global helper `e()` and `View::escape()` use `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
3. **CSRF Protection:** `App\Helpers\Csrf` generates cryptographically random 32-byte tokens (`random_bytes`) and validates them with `hash_equals()` and TTL expiration. Enforced on `POST` routes via `CsrfMiddleware`.
4. **Session Hardening:** `App\Core\Session` enables `session.use_strict_mode=1`, `session.use_only_cookies=1`, `HttpOnly`, configurable `Secure`, `SameSite=Lax`, and session ID regeneration support.
5. **Security Headers:** `SecurityHeadersMiddleware` sets `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, and baseline `Content-Security-Policy`.
6. **Open-Redirect Prevention:** `Url::isSafeInternalPath()` blocks external URLs, protocol-relative URLs (`//evil.com`), backslashes, and null bytes.
7. **Directory Protection:** Root `.htaccess`, `public/.htaccess`, and `storage/.htaccess` disable directory indexing and block direct HTTP access to `app/`, `bootstrap/`, `config/`, `database/`, `docs/`, `resources/`, `routes/`, `storage/`, `tests/`, and `.env`.
8. **Sensitive Log Redaction:** `App\Core\Logger` automatically redacts keys containing `password`, `token`, `secret`, `api_key`, `cookie`, `csrf`, `otp`, `pin`, and `db_password`.
9. **Production Error Isolation:** `ErrorHandler` hides stack traces and internal exception messages when `APP_DEBUG=false`.
10. **Authorization Guards:** `AuthMiddleware`, `RoleMiddleware`, `PermissionMiddleware`, and `AdminAuthMiddleware` (including idle admin session expiration) enforce backend access control.
11. **InfinityFree Compliance Gate:** `StorageManager` unconditionally returns `DisabledInfinityFreeStorage` under `DEPLOYMENT_PROFILE=infinityfree`, blocking unauthorized user-file upload/distribution.

## Pending Security Phases
- Password hashing/verification workflows, DB-backed login throttling, account lockout, TOTP MFA for Super Admin (Phase 05 & Phase 12).
- Full OWASP security audit and penetration-style test suite (Phase 16).
