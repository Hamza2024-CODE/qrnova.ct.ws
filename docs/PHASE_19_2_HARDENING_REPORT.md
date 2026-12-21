# QRNova — Phase 19.2: Concurrency Hardening, Idempotency & MFA Encryption Report

**Date:** 2026-12-21  
**Database Tested:** `10.4.32-MariaDB` (local XAMPP, temporary DB `qrnova_phase19_2_parallel`, dropped cleanly after run)  
**PHP Version:** `8.0.30` CLI  

---

## 1. Fixes Implemented & Live-Verified

### A. Atomic Storage Quota Reservation & Safe Commit (`FileLifecycleService.php`)
- **First-row initialization:** Race-safe `INSERT IGNORE` (MySQL/MariaDB) / `INSERT OR IGNORE` (SQLite) inside transaction.
- **Reservation:** Single atomic conditional `UPDATE`:
  ```sql
  UPDATE storage_quotas
  SET reserved_bytes = reserved_bytes + ?, updated_at = CURRENT_TIMESTAMP
  WHERE user_id = ? AND (used_bytes + reserved_bytes + ?) <= allocated_bytes
  ```
- **Commit guard:** Requires `AND reserved_bytes >= ?` and verifies `rowCount() === 1`, preventing `used_bytes` drift on repeated commit.
- **Release guard:** `CASE WHEN reserved_bytes >= ? THEN reserved_bytes - ? ELSE 0 END` prevents `BIGINT UNSIGNED` underflow.
- **4-Process Parallel Proof (MariaDB 10.4.32):** `4` simultaneous OS processes requesting `40` bytes each against `allocated_bytes=100` → **`ok=2, denied=2, reserved_bytes=80` (`PASS`)**.

### B. Zero-Deadlock First-Row Invoice Sequence (`BillingRepository.php`)
- **Important finding during parallel stress test:** `INSERT IGNORE` + `SELECT ... FOR UPDATE` caused an actual InnoDB **`1213 Deadlock`** (`S -> X` lock upgrade) under 4 parallel processes hitting a brand-new `year=2031` row.
- **Final fix:** Replaced with textbook single-statement atomic upsert acquiring an exclusive (`X`) lock directly + connection-scoped `LAST_INSERT_ID()`:
  ```sql
  INSERT INTO invoice_sequences (year, last_number)
  VALUES (?, LAST_INSERT_ID(1))
  ON DUPLICATE KEY UPDATE
      last_number = LAST_INSERT_ID(last_number + 1),
      updated_at = CURRENT_TIMESTAMP
  ```
  followed immediately by `SELECT LAST_INSERT_ID() AS seq`.
- **4-Process Parallel Proof (MariaDB 10.4.32):** `4` simultaneous OS processes generating `5` invoices each on brand-new `year=2031` → **`total=20, unique=20, errors=0` (`INV-2031-000001`..`INV-2031-000020`, `PASS`)**.

### C. MFA Secret Encryption Lifecycle (`SecretCipher.php`, `AuthService.php`, `Logger.php`)
- **At rest:** `mfa_secret` encrypted using **AES-256-GCM** (`enc:v1:` prefix + 12-byte random IV + 16-byte authentication tag), key derived via SHA-256 from `APP_KEY` (stored strictly in `.env`, outside DB and Git).
- **Decrypt-on-verify only:** Decrypted solely inside `verifyMfaCode()` / `completePendingMfaLogin()`.
- **Legacy migration:** If an existing row contains a plaintext `mfa_secret`, successful MFA login automatically re-encrypts it in place and writes an audit log event (`mfa.secret_migrated`).
- **Recovery codes:** Remain hashed via `password_hash(..., PASSWORD_DEFAULT)` and consumed single-use.
- **Log sanitization:** `Logger.php` now explicitly redacts `mfa_secret`, `recovery_code`, and `totp` in addition to `password`, `token`, `secret`, `api_key`, `otp`, `pin`, `db_password`.
- **Live MariaDB Proof:** `[PASS] Legacy plaintext mfa_secret auto-migrated to AES-256-GCM on login`.

---

## 2. Environment Compatibility Status
| Target Environment | Status |
|--------------------|--------|
| Local PHP 8.0.30 CLI + SQLite tests | **PASS** (128 linted, 0 errors; 35/35 passed) |
| Local MariaDB 10.4.32 (incl. 4-process concurrency) | **PASS** |
| Oracle MySQL 8.0 live server | **NOT EXECUTED** |
| InfinityFree (`qrnova.ct.ws`, PHP 8.4, `sql208.infinityfree.com`) | **NOT EXECUTED** |

**Overall Verdict:** **`READY FOR DEPLOYMENT WITH DOCUMENTED LIMITATIONS`** (All 4 Phase 19.1 defects are fixed and proven live on MariaDB 10.4.32; final `PRODUCTION READY` requires live verification on `qrnova.ct.ws`).
