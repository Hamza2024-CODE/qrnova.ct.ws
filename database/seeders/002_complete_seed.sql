-- ============================================================================
-- QRNova — Complete Seed Data (MySQL 8 / MariaDB)
-- Safe to re-run with INSERT IGNORE.
-- ============================================================================

INSERT IGNORE INTO roles (name, slug, description) VALUES
('Super Admin', 'super_admin', 'Full developer platform control'),
('Admin', 'admin', 'Operations and payment review administrator'),
('Support Agent', 'support_agent', 'Customer support operations'),
('Premium User', 'premium_user', 'Paid subscription customer'),
('Free User', 'free_user', 'Default free-tier customer');

INSERT IGNORE INTO permissions (name, slug, module) VALUES
('View Users', 'users.view', 'users'),
('Create Users', 'users.create', 'users'),
('Update Users', 'users.update', 'users'),
('Suspend Users', 'users.suspend', 'users'),
('Delete Users', 'users.delete', 'users'),
('View Plans', 'plans.view', 'plans'),
('Manage Plans', 'plans.manage', 'plans'),
('View Subscriptions', 'subscriptions.view', 'subscriptions'),
('Manage Subscriptions', 'subscriptions.manage', 'subscriptions'),
('View Payments', 'payments.view', 'payments'),
('Review Payments', 'payments.review', 'payments'),
('Approve Payments', 'payments.approve', 'payments'),
('Reject Payments', 'payments.reject', 'payments'),
('Create QR', 'qr.create', 'qr'),
('View QR', 'qr.view', 'qr'),
('Update QR', 'qr.update', 'qr'),
('Delete QR', 'qr.delete', 'qr'),
('Create Barcode', 'barcode.create', 'barcode'),
('View Barcode', 'barcode.view', 'barcode'),
('Delete Barcode', 'barcode.delete', 'barcode'),
('View Analytics', 'analytics.view', 'analytics'),
('Manage Settings', 'settings.manage', 'settings'),
('View Audit Logs', 'audit.view', 'audit'),
('View Storage Metadata', 'storage.metadata.view', 'storage'),
('Upload Files', 'storage.upload', 'storage');

INSERT IGNORE INTO storage_providers (code, name, supports_uploads, supports_public_distribution, is_active, notes) VALUES
('infinityfree_disabled', 'InfinityFree Policy-Compliant Disabled Adapter', 0, 0, 1, 'User file hosting and distribution disabled on InfinityFree.'),
('local_development', 'Local Development Private Storage', 0, 0, 0, 'Development and testing only.'),
('approved_production', 'Approved Production Storage', 0, 0, 0, 'Reserved for compliant external environments.');

INSERT IGNORE INTO plans (name, slug, description, price, currency, billing_period, storage_limit_bytes, active_qr_limit, max_file_size_bytes, retention_days, dynamic_qr_enabled, analytics_enabled, svg_pdf_export_enabled, priority_support, api_access_enabled, active, sort_order) VALUES
('Free', 'free', 'Starter plan with static QR codes and basic barcodes', 0.00, 'DZD', 'free', 104857600, 10, 10485760, 15, 0, 0, 0, 0, 0, 1, 1),
('Pro', 'pro', 'Dynamic QR codes, analytics, SVG & PDF exports', 1500.00, 'DZD', 'monthly', 5368709120, 200, 52428800, 180, 1, 1, 1, 1, 0, 1, 2),
('Business', 'business', 'High-volume QR/Barcode management, reports & API architecture', 4500.00, 'DZD', 'monthly', 53687091200, 2000, 104857600, 365, 1, 1, 1, 1, 1, 1, 3);

INSERT IGNORE INTO qr_categories (name, slug, description) VALUES
('Business', 'business', 'Corporate websites, vCards, and brochures'),
('Marketing', 'marketing', 'Campaigns, promotions, and social profiles'),
('Hospitality', 'hospitality', 'Digital menus and guest Wi-Fi'),
('Events', 'events', 'Calendar events and location pins'),
('Products', 'products', 'Product pages and mobile apps');

INSERT IGNORE INTO qr_templates (name, slug, qr_configuration, is_premium, active) VALUES
('Classic Blue', 'classic-blue', '{"fg":"#1455A0","bg":"#FFFFFF","ec":"M","margin":4,"dot_style":"square","frame":""}', 0, 1),
('Midnight Slate', 'midnight-slate', '{"fg":"#0F172A","bg":"#FFFFFF","ec":"M","margin":4,"dot_style":"rounded","frame":""}', 0, 1),
('Ocean Rounded', 'ocean-rounded', '{"fg":"#2878D0","bg":"#F4F8FF","ec":"Q","margin":4,"dot_style":"rounded","frame":"SCAN ME"}', 1, 1),
('Emerald Retail', 'emerald-retail', '{"fg":"#047857","bg":"#FFFFFF","ec":"M","margin":4,"dot_style":"dots","frame":""}', 1, 1);

INSERT IGNORE INTO localization_settings (locale_code, display_name, direction, is_default, is_enabled) VALUES
('ar', 'العربية', 'rtl', 1, 1),
('fr', 'Français', 'ltr', 0, 1),
('en', 'English', 'ltr', 0, 1);

INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('platform_name', 'QRNova'),
('contact_email', 'support@qrnova.example'),
('default_locale', 'ar'),
('registration_enabled', '1'),
('maintenance_mode', '0'),
('baridimob_rip', '00799999000000000000'),
('baridimob_account_holder', 'QRNova — Configure in Super Admin'),
('baridimob_instructions', 'Send the exact DZD amount via BaridiMob or CCP transfer, then submit your official transaction reference. Never share your password, PIN, or OTP.'),
('free_retention_days', '15'),
('file_hosting_policy_note', 'User file hosting and distribution are disabled on InfinityFree deployments.');

INSERT IGNORE INTO cleanup_jobs (job_name, last_status, items_processed, summary) VALUES
('expire_subscriptions', 'never', 0, 'Marks overdue active subscriptions as expired/grace period.'),
('purge_old_login_attempts', 'never', 0, 'Removes login attempt counters older than 30 days.'),
('expire_password_resets', 'never', 0, 'Removes expired single-use password reset tokens.'),
('expire_file_metadata', 'never', 0, 'Marks expired metadata entries without distributing files.');
