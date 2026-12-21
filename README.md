# QRNova — Native PHP MVC SaaS Platform

**Current Status:** Phase 01 — System Architecture & Project Foundation

QRNova is a modular QR Code & Barcode SaaS platform built with **Native PHP 8.x MVC** (no Laravel, no Composer runtime required on the server), **MySQL 8 / MariaDB compatible PDO**, and multi-language support (**Arabic RTL**, **French LTR**, **English LTR**) with Light/Dark Mode.

## Hosting Constraint Notice (InfinityFree)
InfinityFree prohibits file hosting, file sharing, and file distribution services, as well as Cron jobs and external MySQL connections. QRNova explicitly enforces a storage capability gate (`config/storage.php`): under `DEPLOYMENT_PROFILE=infinityfree`, `DisabledInfinityFreeStorage` is always selected and user-file upload/distribution stays disabled.

## Local Installation (XAMPP)
1. Place the project in `c:\xampp\htdocs\code-qr`.
2. Copy `.env.example` to `.env` and update `DB_*` credentials and `APP_BASE_PATH=/code-qr/public`.
3. Import `database/schema.sql` and `database/seeders/001_initial_seed.sql` into your MySQL database.
4. Ensure Apache `mod_rewrite` is enabled and open `http://localhost/code-qr/public/`.
5. Check JSON runtime status at `http://localhost/code-qr/public/health`.

## Running Automated Tests
No Composer or PHPUnit is required:
```powershell
C:\xampp\php\php.exe tests\run.php
```

## Documentation
- [Architecture](docs/ARCHITECTURE.md)
- [Database & ERD](docs/DATABASE.md)
- [Security](docs/SECURITY.md)
- [Deployment](docs/DEPLOYMENT.md)
- [API Design](docs/API.md)
- [Roadmap](docs/ROADMAP.md)
