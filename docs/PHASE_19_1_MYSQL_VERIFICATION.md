# QRNova — Phase 19.1: Live MySQL / MariaDB Compatibility Verification

**Verification Date:** 2026-12-21  
**Project Path:** `C:\xampp\htdocs\code-qr`  
**Code Changes During Verification:** None (codebase preserved per Phase 19.1 instructions).  
**Temporary Test Database:** `qrnova_phase19_1_verify` (created fresh and dropped cleanly; no existing database modified).

---

## 1. Environment Discovery
| Component | Observed Value | Status |
|-----------|----------------|--------|
| PHP Version | `8.0.30 (cli) (ZTS Visual C++ 2019 x64)` | PASS |
| PDO Drivers | `mysql`, `sqlite` | PASS |
| DB Server Running | `10.4.32-MariaDB` (`mysqld` PID `22092`, TCP `127.0.0.1:3306` OPEN) | PASS |
| SQL Mode | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` | PASS |
| Apache Running | `httpd` (PIDs `18752`, `33568`) | PASS (HTTP tests NOT EXECUTED in Phase 19.1) |
| `.env` Present | `False` (template `.env.example` exists) | NOT EXECUTED (not deployed yet) |
| Existing `qrnova` DB | `NO` | SAFE |
| MySQL 8.0 Oracle Server | Not installed (local XAMPP runs MariaDB 10.4.32) | NOT EXECUTED (test target was MariaDB 10.4.32) |

---

## 2. Verification Test Results (Actual Live Execution)

| Section | Test / Operation | Exact SQL / Mechanism | DB Version | Executed? | Result | Details / Error |
|---------|------------------|-----------------------|------------|-----------|--------|-----------------|
| ENV | Connect to live server | `SELECT VERSION()` | `10.4.32-MariaDB` | Yes | **PASS** | `sql_mode=NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` |
| SCHEMA | Import `database/schema.sql` | `exec(schema.sql)` + `SHOW TABLE STATUS` | `10.4.32-MariaDB` | Yes | **PASS** | **31 tables**, **29 foreign keys**, **0 non-InnoDB** |
| SCHEMA | Import `database/seeders/002_complete_seed.sql` | `exec(002_complete_seed.sql)` | `10.4.32-MariaDB` | Yes | **PASS** | `roles=5, permissions=25, plans=3, providers=3, templates=4, settings=10, cleanup_jobs=4` |
| SCHEMA | Seeder idempotency (2nd run) | Re-execute `002_complete_seed.sql` | `10.4.32-MariaDB` | Yes | **PASS** | `roles=5` (no duplicates) |
| PDO | Native prepare `INT/BOOL/NULL/STR` + `LIMIT ? OFFSET ?` | `SELECT * FROM pdo_bind_probe WHERE flag = ? ORDER BY id ASC LIMIT ? OFFSET ?` (`EMULATE_PREPARES=false`) | `10.4.32-MariaDB` | Yes | **PASS** | Returned `[{"id":3,"label":"Row3","flag":1,"amount":"4500.00"}]` |
| PDO | `NULL` bind & fetch | `INSERT NULL` + `SELECT ... WHERE label IS NULL LIMIT ?` | `10.4.32-MariaDB` | Yes | **PASS** | Returned `{"id":2,"label":null,"flag":0,"amount":"0.00"}` |
| PDO | `UPDATE` & `DELETE` typed `rowCount()` | `UPDATE pdo_bind_probe SET flag = ? WHERE id = ?` / `DELETE` | `10.4.32-MariaDB` | Yes | **PASS** | `updated=1, deleted=1` |
| PDO | Transaction rollback | `BEGIN / INSERT / throw / ROLLBACK` | `10.4.32-MariaDB` | Yes | **PASS** | Row count remained `2` |
| PDO | All Repository `LIMIT/OFFSET` methods | `UserRepository`, `QrRepository`, `BarcodeRepository`, `BillingRepository`, `SystemRepository` | `10.4.32-MariaDB` | Yes | **PASS** | All executed cleanly with `ATTR_EMULATE_PREPARES=false` |
| FILES | InfinityFree upload rejection | `FileLifecycleService::storePrivateFile()` under `infinityfree` | `10.4.32-MariaDB` | Yes | **PASS** | Threw `StorageCapabilityException` |
| FILES | `reserveQuota` / `commitQuota` / `releaseReservation` | `CASE WHEN col >= ? THEN col - ? ELSE 0 END` on `BIGINT UNSIGNED` | `10.4.32-MariaDB` | Yes | **PASS (with drift caveat below)** | `afterCommit={"used_bytes":60,"reserved_bytes":0}`, `afterRepeatRelease={"reserved_bytes":0}` (no underflow!) |
| FILES | **Repeated `commitQuota()` safety** | Calling `commitQuota($id, 10)` when `reserved_bytes=0` | `10.4.32-MariaDB` | Yes | **FAIL** | **`used_bytes` drifted from `60` to `70`** because `UPDATE` lacks `AND reserved_bytes >= ?` guard |
| FILES | Store, ownership isolation, expiration, delete & release | `FileLifecycleService` end-to-end | `10.4.32-MariaDB` | Yes | **PASS** | `readOk=1, otherBlocked=1, expBlocked=1, finalUsed=0` |
| FILES | **Concurrent quota reservation (2 connections)** | 2 separate PDO connections both reserving `70` against `allocated_bytes=100` | `10.4.32-MariaDB` | Yes | **FAIL** | **REAL CONCURRENCY BUG REPRODUCED:** `{"allocated_bytes":100,"used_bytes":0,"reserved_bytes":140}` (`reserveQuota()` lacks `FOR UPDATE` / atomic conditional `UPDATE`) |
| BILLING | **First-time `invoice_sequences` row creation (2 connections)** | 2 separate PDO connections calling `nextInvoiceNumber(2029)` when row does not exist | `10.4.32-MariaDB` | Yes | **FAIL (lock timeout)** | `invA=INV-2029-000001`; `connB` hit `SQLSTATE[HY000]: 1205 Lock wait timeout exceeded; try restarting transaction` (no duplicate created, but should use `INSERT IGNORE` before `SELECT ... FOR UPDATE`) |
| BILLING | Existing `invoice_sequences` row `FOR UPDATE` serialization | 2 separate PDO connections calling `nextInvoiceNumber(2029)` | `10.4.32-MariaDB` | Yes | **PASS** | `n1=INV-2029-000002`; `connB` properly blocked by InnoDB row lock (`1205` at 2s timeout) |
| BILLING | Payment approval + sequential invoice + idempotency | `approvePayment()` called twice on MariaDB | `10.4.32-MariaDB` | Yes | **PASS** | `invoice=INV-2026-000001`, `doubleBlocked=1` |
| BILLING | Invoice sequence rollback integrity | `BEGIN / nextInvoiceNumber(2029) / ROLLBACK` | `10.4.32-MariaDB` | Yes | **PASS** | `before=2, after=2` |
| HOST | Real MySQL 8.0 (Oracle) & InfinityFree live host | Remote deployment | N/A | No | **NOT EXECUTED** | Not tested on InfinityFree or Oracle MySQL 8.0 yet |

---

## 3. SQL Portability Audit Summary
- **SQLite-only syntax in `app/Repositories/` and `app/Services/`:** None remaining (`PRAGMA foreign_keys = ON` exists only inside the `driver === 'sqlite'` branch of `app/Core/Database.php:48`).
- **`MAX(0, ...)` fix:** Verified working on `BIGINT UNSIGNED` columns in live MariaDB 10.4.32 with zero SQL errors or underflow.
- **Typed `bindValue()`:** Verified working across all repositories with `PDO::ATTR_EMULATE_PREPARES => false`.
- **Reserved words / JSON / `sql_mode`:** `schema.sql` imported all 31 tables and 29 FKs cleanly on MariaDB 10.4.32 (`NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`). Note: MariaDB 10.4 implements `JSON` as `LONGTEXT` with `json_valid()` check; Oracle MySQL 8.0 native `JSON` remains **NOT EXECUTED**.

---

## 4. Security Verification Status
| Check | Evidence | Status |
|-------|----------|--------|
| `mfa_secret` encryption at rest | `AuthService.php:177,186,334` & `UserRepository.php:148` read/write plaintext | **FAIL (Outstanding)** |
| `mfa_recovery_codes` hashing | `AuthService.php:320` hashes with `password_hash(..., PASSWORD_DEFAULT)` | **PASS** |
| Password hashing | `AuthService.php:64,287,307` use `password_hash(..., PASSWORD_DEFAULT)` + `password_verify()` | **PASS** |
| SQL injection resistance | Prepared statements with explicit `bindValue()` + `EMULATE_PREPARES=false` | **PASS** |
| User data isolation | Verified live (`otherBlocked=1` in `FileLifecycleService`) | **PASS** |
| DB credential protection | `.env` excluded in `.gitignore`, blocked via `.htaccess` | **PASS** |
| Audit log sanitization | `Logger.php` redacts sensitive keys | **PASS** |

---

## 5. Reproducible Defects Found (Fix Before Production)
1. **[HIGH — Concurrency]** `FileLifecycleService::reserveQuota()` allows `reserved_bytes` to exceed `allocated_bytes` under concurrent transactions (`140 > 100` reproduced live). **Fix:** Use `SELECT ... FROM storage_quotas WHERE user_id = ? FOR UPDATE` (on MySQL/MariaDB) or an atomic conditional `UPDATE ... WHERE user_id = ? AND (used_bytes + reserved_bytes + ?) <= allocated_bytes` checking `rowCount() === 1`.
2. **[MEDIUM — Idempotency]** `FileLifecycleService::commitQuota()` increments `used_bytes` even when `reserved_bytes < $bytes` (`60 → 70` reproduced live). **Fix:** Guard `UPDATE storage_quotas SET reserved_bytes = reserved_bytes - ?, used_bytes = used_bytes + ? WHERE user_id = ? AND reserved_bytes >= ?` and verify `rowCount() === 1`.
3. **[MEDIUM — Initialization Race]** `BillingRepository::nextInvoiceNumber()` triggers lock-wait timeout when two concurrent transactions create the first row for a new year. **Fix:** Run `INSERT IGNORE INTO invoice_sequences (year, last_number) VALUES (?, 0)` (outside the conflict path) before `SELECT last_number ... FOR UPDATE`.
4. **[HIGH — Security]** Encrypt `users.mfa_secret` at rest using authenticated encryption (`openssl_encrypt` AES-256-GCM) with a key derived from `APP_KEY`.

---

## 6. Overall Phase 19.1 Verdict
- **Local MariaDB 10.4.32 Core Compatibility:** **PASS WITH 3 REPRODUCIBLE CONCURRENCY/IDEMPOTENCY DEFECTS**
- **Oracle MySQL 8.0 Live Compatibility:** **NOT EXECUTED**
- **InfinityFree Live Compatibility:** **NOT EXECUTED**
- **Production Readiness Status:** **NOT `PRODUCTION READY`** (remains **`READY FOR DEPLOYMENT WITH DOCUMENTED LIMITATIONS`** until defects #1–#4 are fixed and InfinityFree deployment is live-tested).
