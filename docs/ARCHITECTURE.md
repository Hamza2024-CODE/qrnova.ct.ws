# QRNova — System Architecture (Updated)

## Architectural Principles
- **Native PHP 8.x Custom MVC** (strictly compatible with PHP 8.0+ without Composer execution on the host).
- **Front Controller Pattern:** All HTTP traffic enters through `public/index.php`.
- **Separation of Concerns:**
  - `Controllers/`: Thin HTTP orchestration only.
  - `Services/`: Business logic and domain rules.
  - `Repositories/`: Exclusive home for PDO SQL queries (typed `bindValue` supporting native MySQL prepares).
  - `Models/`: Pure data representation with hidden sensitive fields.
  - `Middleware/`: Cross-cutting concerns (Security Headers, Locale, CSRF, Auth, Guest, Role, Permission, Admin session expiry).
  - `Validators/`: Reusable input validation returning structured errors.
- **Explicit Hosting Capability Gate:** `StorageManager` resolves `DisabledInfinityFreeStorage` whenever `DEPLOYMENT_PROFILE=infinityfree`.

## Request Lifecycle Diagram

```mermaid
flowchart TD
    Client["HTTP Client (Browser / PWA)"] --> PublicHT["public/.htaccess"]
    PublicHT --> Front["public/index.php"]
    Front --> Boot["bootstrap/app.php"]
    Boot --> App["App\\Core\\Application"]
    App --> Router["App\\Core\\Router"]
    Router --> MW["Middleware Pipeline (SecurityHeaders -> Locale -> Route MW)"]
    MW --> Ctrl["Controller (Home / Auth / Dashboard / Admin)"]
    Ctrl --> Svc["Service Layer (Auth / Qr / Barcode / Billing / FileLifecycle / Maintenance / Report)"]
    Svc --> Repo["Repository Layer (PDO Prepared Statements + Typed Binding)"]
    Repo --> DB[("MySQL 8 / MariaDB")]
    Svc --> Storage["StorageManager (Capability Gate)"]
    Storage --> Disabled["DisabledInfinityFreeStorage (Default)"]
    Storage --> LocalDev["LocalDevelopmentStorage (Dev/Tests Only)"]
    Ctrl --> View["App\\Core\\View + Translator (AR/FR/EN)"]
    View --> Resp["App\\Core\\Response"]
    Resp --> Client
```

## Directory Layout (Actual Repository)
- `app/Core/` — `Autoloader`, `Env`, `Config`, `Database`, `Logger`, `Request`, `Response`, `Session`, `Router`, `Translator`, `View`, `ErrorHandler`, `Application`, `BaseController`, `BaseModel`, `BaseRepository`, `BaseService`.
- `app/Controllers/` — `HomeController`, `AuthController`, `DashboardController`, `AdminController`.
- `app/Repositories/` — `UserRepository`, `QrRepository`, `BarcodeRepository`, `BillingRepository`, `SystemRepository`.
- `app/Services/` — `AuthService`, `BillingService`, `FileLifecycleService`, `HealthService`, `MaintenanceService`, `ReportService`, `Qr/*` (`QrMatrixEncoder`, `QrPayloadBuilder`, `QrService`), `Barcode/*` (`BarcodeEncoder`, `BarcodeService`), `Storage/*` (`StorageInterface`, `StorageManager`, `DisabledInfinityFreeStorage`, `LocalDevelopmentStorage`, `ApprovedProductionStorage`).
- `app/Middleware/` — `MiddlewareInterface`, `SecurityHeadersMiddleware`, `LocaleMiddleware`, `CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `RoleMiddleware`, `PermissionMiddleware`, `AdminAuthMiddleware`.
- `app/Helpers/` — `Csrf`, `CsvExporter`, `Icon`, `Paginator`, `PdfBuilder`, `PngBuilder`, `Security`, `Totp`, `Url`, `Uuid`, `functions.php`.
- `app/Validators/` — `Validator`.
- `app/Exceptions/` — Domain & HTTP exceptions.
- `config/` — `app.php`, `database.php`, `security.php`, `storage.php`, `permissions.php`.
- `database/` — `schema.sql`, `sqlite_schema.sql`, `seed_admin.php` (CLI-only), `migrations/`, `seeders/`.
- `public/` — `index.php`, `.htaccess`, `manifest.webmanifest`, `sw.js`, `robots.txt`, `assets/{css,js,images,icons}`.
- `mobile/` — Flutter Material 3 modular app scaffold (`lib/main.dart`, `lib/l10n/strings.dart`, `lib/services/api_client.dart`, `lib/screens/*`, `android/`).
- `resources/views/` — Layouts (`public`, `auth`, `dashboard`, `admin`), reusable components, public/auth/dashboard/admin views.
- `resources/lang/` — `ar/`, `fr/`, `en/`.
- `routes/` — `web.php`, `user.php`, `admin.php`.
- `storage/` — Protected runtime `logs/`, `cache/`, `temporary/` (blocked via `.htaccess`).
- `tests/` — Zero-dependency test runner covering `Unit/`, `Integration/`, `Security/`, `Feature/`.
