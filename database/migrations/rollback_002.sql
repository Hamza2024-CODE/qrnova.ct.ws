-- Rollback strategy for Phase 02 schema (DESTRUCTIVE: removes all QRNova tables)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS localization_settings, cleanup_jobs, user_activity, api_tokens, audit_logs,
    system_settings, contact_messages, support_tickets, notifications, invoices, invoice_sequences,
    payment_proofs, payments, scan_analytics_daily, qr_scans, barcode_records, qr_codes, qr_templates,
    qr_categories, file_metadata, storage_providers, storage_quotas, subscriptions, plans,
    login_attempts, password_reset_tokens, user_sessions, users, role_permissions, permissions, roles;
SET FOREIGN_KEY_CHECKS = 1;
