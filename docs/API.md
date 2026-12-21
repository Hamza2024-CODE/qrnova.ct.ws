# QRNova — API Architecture Notes (Phase 01)

> Notice: Direct native mobile API access against InfinityFree may be blocked by InfinityFree's browser-challenge security controls. Do not claim mobile API connectivity until verified in the target hosting environment (Phase 15 & Phase 16).

## Phase 01 Endpoints
| Method | Path | Route Name | Auth | Description |
|--------|------|------------|------|-------------|
| GET | `/` | `home` | Public | Foundation landing page displaying real runtime capabilities |
| GET | `/health` | `health` | Public | JSON runtime, extension, and storage capability report |
| GET | `/lang/{locale}` | `locale.switch` | Public | Switches active locale (`ar`, `fr`, `en`) and safely redirects |
| GET | `/dashboard` | `dashboard.home` | `auth` | Protected placeholder for Phase 09 User Dashboard |
| GET | `/admin` | `admin.home` | `admin_auth` | Protected placeholder for Phase 12 Super Admin panel |
