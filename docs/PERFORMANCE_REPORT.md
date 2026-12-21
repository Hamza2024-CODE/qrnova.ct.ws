# QRNova — Performance Report (Phase 16)

## Architecture Efficiency
- **Zero-framework PHP MVC:** No Laravel/Symfony boot overhead — minimal memory footprint ideal for shared hosting (InfinityFree).
- **Zero Composer runtime:** Single lightweight PSR-4 autoloader.
- **No external CDN runtime dependencies required:** Inline Lucide-style SVGs, pure-PHP QR/Barcode/PNG/PDF generation, single compact `app.css` and `app.js`.
- **Database Indexing:** All high-cardinality lookup columns (`user_id`, `public_uuid`, `email`, `status`, `expires_at`, `created_at`, `(method, transaction_reference)`) are indexed in `database/schema.sql`.
- **Service Worker Caching:** Public static assets served cache-first while private/authenticated routes bypass SW cache.

## Limitations
- Load/stress testing with realistic concurrent users has **not** been executed against a live Apache/MySQL server yet.
