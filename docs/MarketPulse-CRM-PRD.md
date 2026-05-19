# MarketPulse CRM — Product Requirements Document

**Version:** 1.0
**Owner:** Fai (CRM Manager, Sinergi Group)
**Last updated:** 18 May 2026
**Status:** Draft — ready for design + build kickoff

---

## 1. Background & Context

Sinergi Group operates two skincare brands — **Amura** (anti-aging) and **Reglow** (value-for-money) — across two CRM channels: **Social Commerce (WhatsApp)** and **Marketplace (Shopee + TikTok Shop)**.

Today, marketplace customer follow-up is fragmented:
- Order data lives in Shopee Seller Center and TikTok Shop Seller Center as separate Excel exports.
- The CRM team has no unified view of who has ordered, how often, or who needs re-engagement.
- Follow-up status (contacted on WA? replied? ignored?) is tracked in scattered Google Sheets.
- Customer segmentation (new vs repeat vs VIP vs at-risk) is done manually, if at all.

**MarketPulse CRM** is the internal tool that fixes this. It ingests Shopee and TikTok Shop order exports, builds a unified customer database per brand, auto-tags customers by behavior, and gives the CRM team a structured workflow for WhatsApp follow-up.

This PRD covers a fresh Laravel 11 build, full v1 scope, deployed as **two independent instances** — one per brand (Amura, Reglow) — each with its own database and subdomain.

---

## 2. Goals & Non-Goals

### Goals (v1)
1. Replace scattered Excel + Google Sheets workflow with a single web app per brand.
2. Provide one-click Excel import for both Shopee and TikTok Shop order exports.
3. Auto-segment customers into 5 behavioral tags (New, Repeat, VIP, At Risk, Lost) on every import.
4. Give CRM staff a streamlined follow-up screen with inline status updates and direct WhatsApp deep-links.
5. Surface monthly performance (orders, revenue, repeat rate, platform mix) on a dashboard.
6. Support multi-user access with admin/staff role separation.

### Non-Goals (out of scope for v1)
- Direct API integration with Shopee or TikTok Shop (we ingest exports only).
- Outbound WhatsApp sending from the app itself (we link out to wa.me).
- Multi-brand tenancy in a single instance — Amura and Reglow run as fully separate deployments.
- Social Commerce (WhatsApp-origin) order ingestion — that channel is handled elsewhere.
- Mobile app — web-only, responsive design is sufficient.
- Automated email campaigns or marketing automation.

---

## 3. Users & Roles

| Role | Who | Permissions |
|---|---|---|
| **Admin** | CRM Manager (Fai), IT | Full access including `/pengaturan` (user management, password resets). |
| **Staff** | CRM executives running follow-ups | Access to Dashboard, Pelanggan, Pesanan, Import, Follow-Up. Cannot manage users. |

Authentication is session-based (Laravel Breeze, Blade stack). No SSO in v1.

---

## 4. Deployment Model

Two fully independent Laravel instances, one per brand:

| Brand | Subdomain | Database |
|---|---|---|
| Amura | `mrfm.amura.id` | `marketpulse_amura` |
| Reglow | `mrfm.reglow.id` *(or equivalent — confirm)* | `marketpulse_reglow` |

Each instance has its own:
- `.env` file with brand-specific DB credentials and `APP_NAME`.
- Database (no shared tables, no row-level brand_id).
- User accounts (users at one brand cannot log into the other).
- Nginx vhost on the same Ubuntu 22.04 host (PHP 8.2-FPM).

Codebase is the same; deployment is duplicated. This keeps the schema simple and data fully isolated.

**Open question:** Confirm the Reglow subdomain and whether both instances share one VPS or run separately. *(See §13.)*

---

## 5. Functional Requirements

### 5.1 Authentication & Authorization

- **Login page (`/login`):** Split layout — left decorative panel (teal gradient, brand tagline, 3 feature bullets), right form (email, password, remember me, submit).
- **Default admin seeded:** `mnfai.work@gmail.com`, password from `ADMIN_DEFAULT_PASSWORD` env var.
- **Middleware:** All app routes require `auth`. `/pengaturan` additionally requires `role:admin`.
- **Emergency reset route:** `GET /emergency-reset?token=...` — protected by both `EMERGENCY_RESET_TOKEN` env match AND `EMERGENCY_RESET_ENABLED=true`. Returns 404 if either check fails. All accesses logged to `storage/logs/emergency.log` with timestamp, IP, and email reset.

### 5.2 Excel Import (`/import`)

- Two side-by-side upload cards: **Import Shopee** and **Import TikTok Shop**.
- Each card accepts `.xlsx` only (reject `.xls`, `.csv`, others with clear error).
- Format detection by header row (see §6 for column maps).
- **Per-row processing:**
  1. Normalize phone: strip non-numeric; if starts with `62`, prepend `0`; if starts with `8`, prepend `0`.
  2. Normalize amount: strip `Rp`, dots, spaces → integer Rupiah.
  3. Parse `ordered_at` as date (handle both `YYYY-MM-DD HH:mm:ss` and Excel serial).
  4. Insert into `orders` — **skip if `order_number` already exists** (no update, no error).
  5. Upsert into `customers` matched by `username + platform`:
     - Increment `total_orders` by row quantity? **No** — increment by 1 per order row.
     - Add row's `total_amount` to `total_spend`.
     - Update `last_order_at` only if row's `ordered_at` is newer than stored.
     - Update `last_product` only if `last_order_at` was updated.
  6. If customer is newly created, also create a `follow_ups` row with `contact_status = belum_dihubungi`.
- **After all rows processed:** Run `CustomerTagService::recalculateAll()`.
- **Summary panel after import:** Total rows processed, skipped duplicates, new customers created, existing customers updated, row-level errors (collapsible list with row number + reason).
- **Last import timestamp** displayed per platform card, persisted in a simple `import_logs` table or settings key-value.

**Edge cases to handle:**
- Empty file or missing header row → reject with clear error.
- Header row present but no data rows → success with zero-rows summary.
- Phone field empty → store NULL, do not block import.
- Customer name empty → store NULL, fall back to username for display.
- Amount = 0 or negative → import the order but flag in error list.
- Duplicate within the same file → import first occurrence, skip rest.

### 5.3 Customer Tagging (`CustomerTagService`)

Runs after every import. Iterates all customers and assigns one tag using priority order (first match wins):

| Priority | Tag | Rule |
|---|---|---|
| 1 | **VIP** | `total_orders >= 5` OR `total_spend >= 500_000` |
| 2 | **Repeat** | `total_orders >= 2` AND `last_order_at` within 90 days |
| 3 | **New** | `total_orders == 1` |
| 4 | **At Risk** | `last_order_at` between 90 and 180 days ago |
| 5 | **Lost** | `last_order_at` > 180 days ago |

**Implementation notes:**
- Service method: `CustomerTagService::recalculateAll(): int` — returns count of customers updated.
- Also expose `recalculateForCustomer(Customer $c): void` for single-record updates.
- Run inside a DB transaction per chunk of 500 to keep memory bounded.
- "Within 90 days" means `last_order_at >= now()->subDays(90)`.

**Open question:** Is the VIP threshold `Rp 500.000` correct for both brands? Amura has higher AOV than Reglow — we may want per-brand thresholds. *(See §13.)*

### 5.4 Dashboard (`/dashboard`)

4 KPI cards across the top:
1. **Total Pelanggan** — count of customers + % change vs previous month.
2. **Total Pesanan** — count of orders this month + % change.
3. **Total Pendapatan** — sum of `total_amount` this month, formatted as Rupiah + % change.
4. **Pelanggan Repeat** — count of customers tagged Repeat or VIP + % change.

% change formula: `((current - previous) / previous) * 100`. If previous = 0, show "—".

Below the KPIs:
- **Line chart:** "Pendapatan 6 Bulan Terakhir" — monthly revenue, Chart.js, data passed as JSON from controller.
- **Donut chart:** "Distribusi Platform" — Shopee vs TikTok by order count (this month).
- **Table:** "10 Pesanan Terbaru" — columns: No. Pesanan, Pelanggan, Platform, Jumlah, Tanggal, Stage.
- **Sidebar widget:** "Top 5 Pelanggan" by `total_spend`.

All queries indexed and bounded — dashboard must load in < 1.5s with 50k customers and 200k orders.

### 5.5 Pelanggan (`/pelanggan`)

- **Filter bar:** search input (name/phone), platform dropdown (all/Shopee/TikTok), stage dropdown (all/New/Repeat/VIP/At Risk/Lost), "Terapkan" button, "Export CSV" button.
- **Table columns:** No, Nama, No. HP, Platform (icon badge — Shopee = orange "S", TikTok = black "T"), Stage (colored pill — see §7), Total Order, Total Spend (Rupiah), Last Order (formatted `d M Y`), Aksi (view button → customer detail modal or page).
- **Pagination:** 15 per page, with page count and total.
- **Export CSV:** Streams the *currently filtered* result set (not just the visible page). UTF-8 BOM for Excel compatibility.

**Customer detail view:** Show customer header (name, phone, platform, tag, totals), order history table, follow-up history. *(Detail layout TBD — see §13.)*

### 5.6 Pesanan (`/pesanan`)

- **Filter bar:** search (order_number/customer_username/customer_name), platform dropdown, date range picker (default last 30 days), status dropdown.
- **Table columns:** No. Pesanan, Pelanggan, Platform, Produk, Jumlah, Total, Tanggal, Status.
- **Pagination:** 20 per page.
- No export in v1 (orders are source-of-truth in Shopee/TikTok exports already).

### 5.7 Follow-Up (`/follow-up`)

This is the workflow page. CRM staff lives here.

- **Filter bar:** Marketplace, Tanggal Pesanan (date range), Customer Stage, Jumlah Order (min/max), Produk (search).
- **Bulk action bar:** select-all checkbox + counter, "Tandai baris X sampai Y sebagai [status]" range marker + "Terapkan" button.
- **Table columns:** No, Checkbox, Nama Pelanggan, No. HP, MP (platform icon), Stage, Total Order, Produk Terakhir, Tgl Order, **Status Kontak (inline dropdown)**, **Respon Chat (inline text input)**, Aksi (WhatsApp button).
- **Status Kontak options + colors:**
  - `belum_dihubungi` → red
  - `sudah_wa` → blue
  - `menunggu_balasan` → gray
  - `terkontok` → green
  - `diabaikan` → red
  - `gagal_hubungi` → orange
- **WhatsApp link:** `https://wa.me/62{phone-without-leading-0}`. If phone is NULL, button is disabled with tooltip "No phone number".
- **Inline save:** Status dropdown and notes input auto-save on blur via AJAX `PATCH /follow-up/{customer_id}`. Show subtle toast or inline indicator on success/failure.
- **Bulk save:** Apply selected status to range of selected rows. Atomic — all or nothing.
- **Pagination:** 15 per page.
- Default sort: customers with `belum_dihubungi` first, then by `last_order_at` desc.

**Open question:** Should bulk action also support multi-select (not just range)? Range-marker UI is unusual; multi-select with checkboxes is more standard. *(See §13.)*

### 5.8 Pengaturan (`/pengaturan`) — Admin only

- User list table: Name, Email, Role, Created At, Actions.
- "Tambah User" button → modal (name, email, password, role dropdown).
- Reset password action per user → modal with new password field. Admin cannot delete users in v1 (only deactivate? — see §13).
- Middleware: hard 403 for non-admins.

---

## 6. Data Model

### 6.1 Tables

#### `users`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string | unique |
| password | string | bcrypt |
| role | enum('admin','staff') | default 'staff' |
| remember_token | string | |
| created_at, updated_at | timestamp | |

#### `orders`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| order_number | string | unique, indexed |
| platform | enum('shopee','tiktok') | indexed |
| customer_username | string | indexed |
| customer_name | string | nullable |
| customer_phone | string | nullable |
| product_name | string | |
| quantity | integer | default 1 |
| total_amount | bigint | Rupiah |
| order_status | string | |
| ordered_at | date | indexed |
| created_at, updated_at | timestamp | |

Composite index on `(customer_username, platform)` for join performance.

#### `customers`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| username | string | |
| platform | enum('shopee','tiktok') | |
| name | string | nullable |
| phone | string | nullable, indexed |
| tag | enum('new','repeat','vip','at_risk','lost') | default 'new', indexed |
| total_orders | integer | default 0 |
| total_spend | bigint | default 0 |
| last_order_at | date | nullable, indexed |
| last_product | string | nullable |
| created_at, updated_at | timestamp | |

**Unique key:** `(username, platform)`.

#### `follow_ups`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| customer_id | FK → customers.id | cascade delete |
| contact_status | enum (6 values) | default 'belum_dihubungi' |
| notes | text | nullable |
| updated_by | FK → users.id | nullable |
| created_at, updated_at | timestamp | |

**Unique key:** `customer_id` (one follow-up record per customer).

#### `import_logs` *(new — to back the "last import timestamp" display)*
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| platform | enum('shopee','tiktok') | |
| filename | string | |
| rows_processed | integer | |
| rows_imported | integer | |
| rows_skipped | integer | |
| new_customers | integer | |
| updated_customers | integer | |
| errors | json | nullable, array of `{row, reason}` |
| imported_by | FK → users.id | |
| created_at, updated_at | timestamp | |

### 6.2 Column Maps for Import

**Shopee:**
| Excel Header | DB Field | Transform |
|---|---|---|
| No. Pesanan | order_number | trim |
| Username Pembeli | customer_username | trim, lowercase |
| Nama Penerima | customer_name | trim, nullable |
| No. Telepon | customer_phone | strip non-numeric; if starts with 62 → prepend 0; if starts with 8 → prepend 0 |
| Nama Produk | product_name | trim |
| Jumlah | quantity | integer cast |
| Total Harga Produk | total_amount | strip "Rp", dots, spaces → integer |
| Waktu Pembayaran Dilakukan | ordered_at | parse date |
| Status Pesanan | order_status | trim |

**TikTok Shop:**
| Excel Header | DB Field | Transform |
|---|---|---|
| Order ID | order_number | trim |
| Buyer Username | customer_username | trim, lowercase |
| Recipient | customer_name | trim, nullable |
| Phone # | customer_phone | normalize as above |
| Product Name | product_name | trim |
| Quantity | quantity | integer cast |
| Order Amount | total_amount | strip currency → integer |
| Order Create Time | ordered_at | parse date |
| Order Status | order_status | trim |

---

## 7. Design System

**Theme:** Material Design 3, teal-primary. Full color tokens, typography scale, spacing, and radius are specified in the original brief — they go directly into `tailwind.config.js`.

**Font:** Inter, all weights from 400–700.

**Layout primitives:**
- Fixed sidebar `w-64`, brand mark "M" + "MarketPulse" + "CRM Management" subtitle.
- Fixed top header `h-16`: search `w-80`, notification/settings/help icon buttons, user avatar initials.
- Main content offset: `ml-64 pt-16 p-container-margin` (24px).
- Active nav state: `bg-surface-container-low text-primary-container border-l-4 border-primary-container`.

**Platform badges:**
- Shopee — orange square with white "S".
- TikTok — black square with white "T".

**Stage pills:**
- New → blue
- Repeat → orange
- VIP → purple
- At Risk → red
- Lost → gray

(Exact hex values to be locked in design phase — Material 3 surface containers from the token list, not arbitrary colors.)

---

## 8. Tech Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 11 |
| PHP | 8.2 |
| Database | PostgreSQL 14 |
| Auth | Laravel Breeze (Blade stack) |
| Frontend | Blade + Tailwind (Vite) + Alpine.js + Chart.js |
| Excel import | `maatwebsite/excel` |
| Web server | Nginx |
| OS | Ubuntu 22.04 |

---

## 9. Build Sequence

Build and verify in this order. Each step must work before moving on.

1. Laravel scaffold + Tailwind + Alpine.js + Vite config + design tokens.
2. Database migrations (users, orders, customers, follow_ups, import_logs).
3. Eloquent models with relationships.
4. `CustomerTagService` with unit tests.
5. Auth (Breeze) + Login page UI.
6. App layout + sidebar + header.
7. Dashboard.
8. Import feature (Shopee + TikTok parsers + summary panel).
9. Pelanggan page.
10. Pesanan page.
11. Follow-Up page (with AJAX inline save).
12. Pengaturan page.
13. Emergency reset route.
14. AdminSeeder.

---

## 10. Acceptance Criteria (v1 launch)

The app is "done" when:
- [ ] Both Amura and Reglow instances are deployed and reachable on their subdomains.
- [ ] A user can log in, import a Shopee `.xlsx` and a TikTok `.xlsx`, and see customers correctly tagged.
- [ ] Re-importing the same file produces zero new orders (dedupe works).
- [ ] Customer tags refresh on every import and match the priority rules.
- [ ] Follow-Up page inline-saves status and notes without a page reload.
- [ ] WhatsApp links open with correctly formatted Indonesian phone numbers.
- [ ] CSV export from Pelanggan opens cleanly in Excel with no encoding issues.
- [ ] Dashboard loads in < 1.5s with at least 30k customers and 100k orders seeded.
- [ ] Admin can create staff users and reset passwords.
- [ ] Emergency reset route returns 404 when disabled.
- [ ] All `.env` secrets are documented in `.env.example`.

---

## 11. Performance & Operational Targets

| Metric | Target |
|---|---|
| Dashboard load | < 1.5s p95 |
| Import 5k rows | < 30s |
| Import 20k rows | < 2min |
| Pelanggan list page | < 800ms p95 |
| Follow-Up inline save | < 300ms p95 |
| Concurrent users per instance | 5 (small team) |

Backups: nightly `pg_dump` per database, retained 14 days. *(Owner: IT / Fai to confirm.)*

---

## 12. Security

- All POST/PATCH/DELETE routes CSRF-protected (Laravel default).
- Passwords hashed with bcrypt (Laravel default).
- Emergency reset double-gated (token + enabled flag) and logged.
- File upload validation: MIME type check + `.xlsx` extension + 10MB max size.
- No customer PII in URLs (use IDs, not phone numbers).
- `APP_DEBUG=false` in production. Confirm before launch.
- Rate-limit login attempts (5/min per IP) — Laravel's built-in throttle.

---

## 13. Open Questions

Items to resolve before or during build:

1. **Reglow subdomain** — confirm exact URL and SSL setup.
2. **Per-brand VIP threshold** — should Amura's VIP threshold be higher than Reglow's? (Amura AOV is typically higher.)
3. **Customer detail view** — modal vs dedicated `/pelanggan/{id}` page? My recommendation: dedicated page, with order history and follow-up history.
4. **Bulk action UX on Follow-Up** — keep the "range marker" pattern from the spec, or switch to standard multi-select checkboxes? Multi-select is more familiar; range marker is faster for sequentially sorted lists.
5. **User deletion** — admin can reset password but the spec doesn't mention deletion/deactivation. Add soft-delete + deactivation toggle?
6. **Notification icon in header** — what does it actually notify about? In v1, probably remove or stub it.
7. **Search bar in header** — global search across customers + orders, or remove for v1?
8. **Customer merge** — what if the same person orders under different usernames on the same platform? No merge in v1; flag for v2.
9. **Hosting** — single VPS shared by both instances or separate? Disk and DB sizing.
10. **Backup policy** — confirmed cadence and retention.

---

## 14. Out of Scope (parking lot for v2+)

- Shopee / TikTok Shop API integration (live order sync).
- WhatsApp Business API integration (send messages from inside the app).
- Email campaigns and automated drip sequences.
- Customer merge / duplicate resolution UI.
- Multi-brand single instance.
- Mobile app.
- Advanced RFM scoring (the v1 tagging is a simplified surrogate — full RFM with 9 segments lives in the MarketPulse prototype and could be ported later).
- Ambassador / referral program integration (Duta Amura/Reglow).
- Analytics export to BI tools.
- Audit log of all CRM staff actions.

---

## 15. Decision Log

| Date | Decision | Rationale |
|---|---|---|
| 18 May 2026 | Two separate instances, no multi-tenant | Schema simplicity, data isolation, faster v1. |
| 18 May 2026 | Markdown PRD, not docx | Easier to edit alongside code; Claude Code can read directly. |
| 18 May 2026 | Excel import only (no live API) | Sellers Center APIs are complex and rate-limited; export workflow is what the team already uses. |

---

*This PRD is a living document. Update §13 as questions are resolved and §15 as decisions are made.*
