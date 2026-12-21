# QRNova — Database Schema & ERD (Phase 02 Complete)

## Standards & Conventions
- **Engine:** `InnoDB` (MySQL 8 / MariaDB)
- **Charset:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Timestamps:** UTC (`SET time_zone = '+00:00'`)
- **Monetary values:** `DECIMAL(12, 2)` in `DZD`
- **Storage sizes:** `BIGINT UNSIGNED` (bytes)
- **Public references:** `public_uuid` (`CHAR(36)`) on `users`, `qr_codes`, `barcode_records`, `file_metadata`
- **JSON usage:** Restricted strictly to flexible `qr_configuration` and `configuration` columns
- **Payment idempotency:** `UNIQUE KEY uq_payments_tx_ref (method, transaction_reference)` and `UNIQUE KEY uq_payments_order_ref (order_reference)`
- **Sequential Invoices:** Protected via `invoice_sequences` inside DB transaction

## Full 31-Table Module List
1. `roles` 2. `permissions` 3. `role_permissions` 4. `users` 5. `user_sessions` 6. `password_reset_tokens` 7. `login_attempts` 8. `plans` 9. `subscriptions` 10. `storage_quotas` 11. `storage_providers` 12. `file_metadata` 13. `qr_categories` 14. `qr_templates` 15. `qr_codes` 16. `barcode_records` 17. `qr_scans` 18. `scan_analytics_daily` 19. `payments` 20. `payment_proofs` 21. `invoice_sequences` 22. `invoices` 23. `notifications` 24. `support_tickets` 25. `contact_messages` 26. `system_settings` 27. `audit_logs` 28. `api_tokens` 29. `user_activity` 30. `cleanup_jobs` 31. `localization_settings`

## Entity-Relationship Diagram

```mermaid
erDiagram
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : assigned
    roles ||--o{ users : defines
    users ||--o{ user_sessions : owns
    users ||--o{ password_reset_tokens : requests
    users ||--o{ subscriptions : subscribes
    plans ||--o{ subscriptions : defines
    users ||--|| storage_quotas : tracks
    users ||--o{ file_metadata : owns
    storage_providers ||--o{ file_metadata : maps
    users ||--o{ qr_codes : creates
    qr_categories ||--o{ qr_codes : groups
    file_metadata ||--o{ qr_codes : links
    qr_codes ||--o{ qr_scans : records
    qr_codes ||--o{ scan_analytics_daily : aggregates
    users ||--o{ barcode_records : creates
    users ||--o{ payments : submits
    payments ||--o{ payment_proofs : attaches
    payments ||--o| invoices : generates
    users ||--o{ notifications : receives
    users ||--o{ support_tickets : opens
    users ||--o{ audit_logs : logs
    users ||--o{ api_tokens : issues
    users ||--o{ user_activity : produces
```

## Rollback Strategy
Execute [rollback_002.sql](file:///c:/xampp/htdocs/code-qr/database/migrations/rollback_002.sql) ONLY after creating a full database backup via phpMyAdmin. It drops all 31 tables cleanly in dependency-safe mode.

## Technical Review Notes & Known Trade-Offs (Phase 19 Pre-Check)
- **phpMyAdmin import:** Import `database/schema.sql` and `database/seeders/002_complete_seed.sql` directly (`SOURCE ../schema.sql;` inside `database/migrations/*.sql` is CLI-only).
- **Concurrency safety:** `BillingRepository::nextInvoiceNumber()` now appends `FOR UPDATE` on MySQL inside transactions.
- **Typed PDO binding:** `Database::query()` now explicitly binds integers with `PDO::PARAM_INT` so `LIMIT ?` / `OFFSET ?` succeed on MySQL 8 with `EMULATE_PREPARES => false`.
- **ANSI SQL quota arithmetic:** `FileLifecycleService` uses `CASE WHEN col >= ? THEN col - ? ELSE 0 END` (portable across MySQL 8 `BIGINT UNSIGNED` and SQLite; fixed from SQLite-only `MAX(0, ...)`).
- **Future hardening recommendations before scale:**
  1. Encrypt `users.mfa_secret` at rest using an authenticated cipher derived from `APP_KEY`.
  2. Consider migrating `TIMESTAMP` columns to `DATETIME` before year 2038.
  3. Add a MySQL-specific generated column or trigger if DB-level enforcement of "one active subscription per user" is required beyond the transactional check in `BillingService`.
  4. Wire aggregation updates into `scan_analytics_daily` (currently queries read `qr_scans` / `qr_codes.scan_count` directly).
