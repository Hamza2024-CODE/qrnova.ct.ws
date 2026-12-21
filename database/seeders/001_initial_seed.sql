-- ============================================================================
-- QRNova — Initial Seed Data (Phase 01 Foundation)
-- Safe to re-run using INSERT IGNORE.
-- ============================================================================

INSERT IGNORE INTO roles (name, slug, description) VALUES
('Super Admin', 'super_admin', 'Full developer platform control'),
('Admin', 'admin', 'Operations and payment review administrator'),
('Support Agent', 'support_agent', 'Read-mostly customer support agent'),
('Premium User', 'premium_user', 'Paid subscription customer'),
('Free User', 'free_user', 'Default free-tier customer');

INSERT IGNORE INTO storage_providers (code, name, supports_uploads, supports_public_distribution, is_active, notes) VALUES
('infinityfree_disabled', 'InfinityFree Policy-Compliant Disabled Adapter', 0, 0, 1, 'File hosting and distribution are disabled on InfinityFree.'),
('local_development', 'Local Development Private Storage', 0, 0, 0, 'Development and testing only.'),
('approved_production', 'Approved External/Compliant Storage', 0, 0, 0, 'Reserved for future compliant hosting.');

INSERT IGNORE INTO plans (name, slug, description, price, currency, billing_period, storage_limit_bytes, active_qr_limit, max_file_size_bytes, dynamic_qr_enabled, analytics_enabled, active) VALUES
('Free', 'free', 'Starter plan with static QR codes and basic barcodes', 0.00, 'DZD', 'free', 104857600, 10, 10485760, 0, 0, 1),
('Pro', 'pro', 'Dynamic QR codes, analytics, and SVG/PDF exports', 1500.00, 'DZD', 'monthly', 5368709120, 200, 52428800, 1, 1, 1),
('Business', 'business', 'High-volume QR/Barcode management and team controls', 4500.00, 'DZD', 'monthly', 53687091200, 2000, 104857600, 1, 1, 1);
