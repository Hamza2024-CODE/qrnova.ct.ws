# QRNova — Design System Documentation (Phase 03)

## Color Palette
| Token | Value | Role |
|-------|-------|------|
| `--qn-primary` | `#1455A0` | Primary brand actions, active states |
| `--qn-secondary` | `#2878D0` | Hover states, secondary accents |
| `--qn-accent` | `#3B82F6` | Focus rings, highlights |
| `--qn-bg` | `#F4F8FF` | Light canvas background |
| `--qn-surface` | `#FFFFFF` | Cards, panels, topbar, sidebar |
| `--qn-text` | `#0F172A` | Primary body ink |
| `--qn-muted` | `#64748B` | Captions, labels, hints |
| `--qn-border` | `#E2E8F0` | Dividers, input/table borders |
| `--qn-success` | `#10B981` | Verified, active, available |
| `--qn-warning` | `#F59E0B` | Pending, policy notices |
| `--qn-danger` | `#EF4444` | Rejected, destructive, errors |

## Dark Mode
Toggled via `[data-theme="dark"]` with `localStorage` persistence and `prefers-color-scheme` fallback.

## Typography & Directionality
- **Arabic (RTL):** `Cairo`, system fallback (`dir="rtl"`).
- **French & English (LTR):** `Inter`, system fallback (`dir="ltr"`).
- All spacing/borders use logical CSS properties (`margin-inline`, `padding-inline`, `border-inline-start`).

## Icons
- Inline Lucide-style SVG icons via `App\Helpers\Icon::svg()` — zero emojis.

## Responsive Breakpoints
- Tested CSS grid/layout tokens covering `360px`, `390px`, `430px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`, and `4K`.
- Mobile navigation switches to collapsible sidebar drawer + fixed bottom bar under `860px`.
