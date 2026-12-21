# QRNova — Final Deployment Guide (InfinityFree & XAMPP)

## Final Status
**`READY FOR DEPLOYMENT WITH DOCUMENTED LIMITATIONS`**

## Step-by-Step Deployment Checklist
1. Copy `.env.example` to `.env` and configure:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=<random-64-hex-string>`
   - `APP_URL=https://yourdomain.example`
   - `APP_BASE_PATH=` (empty when mapped to domain root; `/code-qr/public` on local XAMPP)
   - `DEPLOYMENT_PROFILE=infinityfree`
   - `STORAGE_DRIVER=infinityfree_disabled`
   - `STORAGE_ALLOW_USER_UPLOADS=false`
   - `STORAGE_ALLOW_PUBLIC_DISTRIBUTION=false`
   - `SESSION_SECURE=true` (once HTTPS is enabled)
   - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (from InfinityFree panel)
2. In phpMyAdmin, import:
   - [database/schema.sql](file:///c:/xampp/htdocs/code-qr/database/schema.sql) (31 normalized InnoDB utf8mb4 tables)
   - [database/seeders/002_complete_seed.sql](file:///c:/xampp/htdocs/code-qr/database/seeders/002_complete_seed.sql)
3. Create your first Super Admin securely via phpMyAdmin (generate hash locally using `php -r "echo password_hash('YOUR_STRONG_PASS', PASSWORD_DEFAULT);"` — never use a default password).
4. Configure official BaridiMob RIP, account holder name, and payment instructions inside **Super Admin -> Settings & Audit**.
5. Confirm `.env`, `config/`, `app/`, `database/`, `storage/`, `tests/` are blocked by `.htaccess` (HTTP 403).
6. Run periodic idempotent metadata cleanup manually from **Super Admin -> Settings & Audit -> Run Metadata Cleanup** (no Cron jobs required).

## Backup & Recovery
- Export full MySQL dump regularly from phpMyAdmin.
- To roll back schema only after backup: [rollback_002.sql](file:///c:/xampp/htdocs/code-qr/database/migrations/rollback_002.sql).
