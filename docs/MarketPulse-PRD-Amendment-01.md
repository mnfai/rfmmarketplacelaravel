# MarketPulse CRM — PRD Amendment 01
**Supersedes:** Sections 5.3, 5.7, and parts of 6.1 in PRD v1.0
**Date:** 18 May 2026
**Reason:** Two corrections to the original brief:
1. Contact channel is Shopee/TikTok in-platform chat — NOT WhatsApp.
2. Follow-up logic replaces simplified 5-tag RFM with a two-track system:
   delivery journey follow-up + RFM segment-based follow-up.

---

## A. Contact Channel Correction

### What changes
Every reference to WhatsApp in the original PRD is **removed**.
The contact channel is **Shopee Chat** (for Shopee orders) and
**TikTok Shop Chat** (for TikTok orders) — the native in-platform
messaging built into each marketplace.

### How it works in MarketPulse
MarketPulse does **not** send messages. It is a **task queue and
tracking system**. The workflow is:

1. MarketPulse surfaces a customer on the Follow-Up screen with
   context (name, order, segment, what to say goal).
2. Staff clicks a deep-link button that opens that customer's chat
   thread directly inside Shopee Seller Center or TikTok Shop
   Seller Center in a new browser tab.
3. Staff sends the message manually inside the platform.
4. Staff returns to MarketPulse, marks the task done, adds a note.

### Deep-link format
- **Shopee:** `https://seller.shopee.co.id/portal/chat?username={customer_username}`
  (Opens Shopee Seller Center chat filtered to that buyer.)
- **TikTok Shop:** `https://seller-id.tiktok.com/message?username={customer_username}`
  (Opens TikTok Shop Seller Center message center for that buyer.)

> **Note:** These deep-links open a tab — they don't guarantee the
> exact chat thread will be pre-selected (Shopee's URL support for
> this varies). The primary value is opening the right platform
> instantly. If deep-linking to a specific chat thread proves
> unreliable in testing, fall back to opening the platform's
> general chat inbox and staff searches manually.

### UI changes from this correction
- All "WhatsApp button" references in the Follow-Up screen →
  replaced with a **"Buka Chat"** button showing the platform icon
  (Shopee orange "S" or TikTok black "T") plus "Chat" label.
- Button opens the deep-link in a new tab.
- Phone number column is removed from the Follow-Up table.
  (Phone is still stored and visible on the Customer detail page,
  but it's not relevant to the marketplace chat workflow.)
- No wa.me link anywhere in the app.

---

## B. New Follow-Up System

The original single-queue Follow-Up page is replaced with a
**two-track Follow-Up system**:

| Track | Name | Logic | Trigger |
|---|---|---|---|
| 1 | **Journey Follow-Up** | Time-based, tied to delivery events | Automatic — fires on import when delivery dates are present |
| 2 | **Segment Follow-Up** | RFM segment-based, relationship management | Automatic — updates on every import when tags recalculate |

Both tracks live on the `/follow-up` page as two tabs:
**"Perjalanan Pesanan"** and **"Segmen Pelanggan"**.

---

## C. Track 1 — Journey Follow-Up (Perjalanan Pesanan)

### Purpose
Catch customers at three high-value moments in the post-purchase
journey. Every order that reaches the right delivery status
automatically enters this queue.

### Three touchpoints

#### Touchpoint 1 — "Paket Terkirim" (Package Sent)
**Trigger:** Order status changes to "shipped" / "in transit" —
detected on import from the `order_status` / `delivery_status`
column in the Excel export.

**Goal:** Open connection early. Customer just paid — they're
engaged and excited. Make them feel appreciated and seen.

**Staff action:** Send a warm message via platform chat:
acknowledge their order, confirm shipment, build anticipation.

**Suggested message context shown in UI:**
> "Halo [Nama]! Pesanan kamu sudah dalam perjalanan 🚚
> Terima kasih sudah belanja di toko kami.
> Semoga kamu suka produknya nanti ya!"

**SLA:** Contact within 24 hours of shipment detection.
**Priority:** High — this is a first-impression moment.

---

#### Touchpoint 2 — "14 Hari Setelah Terima" (D+14 Product Check-In)
**Trigger:** 14 days after `delivery_date` (date package marked
delivered in the Excel export).

**Goal:** Ensure correct usage. If the customer is using the product
wrong, they won't get results and won't repurchase. Catching this
at D+14 is early enough to course-correct.

**Staff action:** Send a helpful usage check-in via platform chat.
Ask how the product is going, offer tips, invite questions.

**Suggested message context shown in UI:**
> "Halo [Nama]! Sudah 2 minggu ya pakai produknya 😊
> Gimana hasilnya sejauh ini?
> Kalau ada pertanyaan soal cara pakai, kami siap bantu!"

**SLA:** Contact within the D+14 to D+17 window (3-day buffer).
**Priority:** Medium.

---

#### Touchpoint 3 — "35 Hari Setelah Terima" (D+35 Repurchase Nudge)
**Trigger:** 35 days after `delivery_date`.

**Goal:** The product is running out (average usage cycle ~30–35 days
for most skincare serums and essences). This is the optimal moment
to re-engage before the customer shops elsewhere.

**Staff action:** Send a repurchase prompt. Recommend reordering,
mention bundle options, share any active promo.

**Suggested message context shown in UI:**
> "Halo [Nama]! Produknya hampir habis nih kira-kira 😄
> Stok kamu gimana? Kalau mau reorder,
> sekarang ada [promo/bundle] lho!"

**SLA:** Contact within the D+35 to D+38 window (3-day buffer).
**Priority:** High — highest conversion window.

---

### Journey Follow-Up data model additions

#### New column on `orders` table:
```
delivery_status   string    nullable — raw status from export
delivery_date     date      nullable — date marked delivered
shipped_date      date      nullable — date marked shipped
```

#### New table: `order_followups`
```
id                bigint PK
order_id          FK → orders.id, cascade delete
touchpoint        enum('shipped', 'd14', 'd35')
status            enum('pending', 'done', 'skipped')
  — pending: not yet contacted
  — done: staff completed the contact
  — skipped: staff marked as skip (customer unresponsive, returned, etc.)
notes             text, nullable
completed_by      FK → users.id, nullable
completed_at      timestamp, nullable
due_date          date — calculated: shipped_date for 'shipped',
                         delivery_date + 14 for 'd14',
                         delivery_date + 35 for 'd35'
created_at, updated_at
```

One row per order per touchpoint. So one order generates up to
3 `order_followups` rows automatically on import.

#### Auto-creation logic (runs during import):
For every order row in the import:
- If `shipped_date` is present AND no existing `order_followups`
  row exists for (order_id, 'shipped') → create one with status
  'pending', due_date = shipped_date.
- If `delivery_date` is present AND no existing row for
  (order_id, 'd14') → create one, due_date = delivery_date + 14.
- If `delivery_date` is present AND no existing row for
  (order_id, 'd35') → create one, due_date = delivery_date + 35.
- Never duplicate. If the row already exists, do not recreate it.

---

### Journey Follow-Up UI (Tab 1)

**Filter bar:**
- Platform (all / Shopee / TikTok)
- Touchpoint (all / Paket Terkirim / 14 Hari / 35 Hari)
- Status (all / Pending / Selesai / Dilewati)
- Date range (due_date range)
- Customer search

**Table columns:**
No | Nama Pelanggan | Platform | Produk | Touchpoint | Due Date |
Hari Tersisa | Status | Catatan | Aksi

**Hari Tersisa** (Days Remaining) logic:
- Positive number in body-md: "3 hari lagi"
- Zero: "Hari ini" in amber
- Negative: "Terlambat X hari" in semantic-down red

**Default sort:** Overdue first (negative Hari Tersisa), then by
due_date ascending.

**Touchpoint pill colors:**
- Paket Terkirim → blue-ish (informational)
- 14 Hari → amber (action needed)
- 35 Hari → green (opportunity / revenue)

**Aksi column:**
- "Buka Chat" button: platform icon (S or T) + "Chat" label,
  opens deep-link in new tab, 36px height
- After clicking: status dropdown auto-changes to "Selesai"
  (staff can override back to Pending or Skipped)

**Status inline update:** Same AJAX PATCH pattern as original spec.

**Bulk action:** Select multiple rows → mark all as Selesai or
Dilewati in one action.

---

## D. Track 2 — Segment Follow-Up (Segmen Pelanggan)

### Purpose
Ongoing relationship management for high-value customers.
Different segments get different treatment strategies.
No time-trigger — this is a standing queue that staff works
through on their own cadence.

### RFM Segment Definitions

Full RFM scoring runs on every import. Each customer gets an
R score (1–4), F score (1–4), M score (1–4) based on quartile
distribution of the customer base. Combined score determines segment.

**Recency (R) — days since last_order_at:**
| Score | Range |
|---|---|
| 4 | 0–30 days |
| 3 | 31–60 days |
| 2 | 61–90 days |
| 1 | > 90 days |

**Frequency (F) — total_orders:**
| Score | Range |
|---|---|
| 4 | ≥ 8 orders |
| 3 | 5–7 orders |
| 2 | 3–4 orders |
| 1 | 1–2 orders |

**Monetary (M) — total_spend:**
| Score | Range |
|---|---|
| 4 | ≥ Rp 1.500.000 |
| 3 | Rp 750.000–1.499.999 |
| 2 | Rp 300.000–749.999 |
| 1 | < Rp 300.000 |

> **Note on thresholds:** These are starting values. After the first
> real import with actual data, recalibrate F and M thresholds to
> match the actual distribution of the customer base per brand
> (Amura and Reglow will have different AOVs).

---

### Segments and Staff Goals

#### 🏆 Champions (R=4, F≥3, M≥3)
**Definition:** Bought recently, buy often, spend a lot.
The brand's best customers.

**Staff goal:** Treat them like VIPs. Offer exclusive vouchers,
early access to new products, personalized recommendations.
These customers are also most likely to leave organic reviews
and refer friends — nurture that.

**Suggested actions shown in UI:**
- Send exclusive voucher via platform chat
- Recommend new / complementary products
- Invite to leave a review
- Offer bundle discount on next purchase

**Contact cadence:** At least once per month proactively.

---

#### 💛 Loyal Buyers (F≥3, M≥2 — any R)
**Definition:** Buy frequently and spend well, but may not be
as recent as Champions. The relationship is established.

**Staff goal:** Keep them engaged. Don't let them drift to
competitors. Reward loyalty, surface product education,
make them feel known.

**Note on R:** A Loyal Buyer with R=1 or R=2 is at risk of
becoming dormant — prioritize these rows in the queue.

**Suggested actions shown in UI:**
- Check in on their current routine
- Share usage tips for products they've bought
- Offer loyalty-specific promo
- Remind them of products they might have missed

**Contact cadence:** Once per 6–8 weeks.

---

#### 💎 Top Spender (M=4, any R, any F)
**Definition:** Total spend ≥ Rp 1.500.000, regardless of
order count or recency.

**Purpose:** This is an **informational rank**, not a task
segment. It tells staff that this customer has high lifetime
value and deserves elevated service — but it doesn't generate
its own follow-up tasks.

**In the UI:** Displayed as a badge/tag on the customer's
profile and in the customer list. Visible in both Follow-Up
tabs as a column so staff can calibrate their tone.

**Does NOT generate separate follow-up rows.** A Top Spender
who is also a Champion gets the Champion treatment.
A Top Spender with low F and R still shows the badge — it
signals history, not current engagement.

---

### Preserved tags from original PRD (now secondary)

The original 5 tags (New, Repeat, VIP, At Risk, Lost) are kept
as **lifecycle stage labels**, separate from RFM segments.
They still auto-calculate but serve a different purpose:

| Tag | What it signals |
|---|---|
| New | First-order customer — likely in the Journey queue |
| Repeat | Ordering regularly but not yet high-frequency |
| VIP | Superseded by RFM Champions/Loyal — keep for backward compat |
| At Risk | Last order 90–180 days ago — flag for reactivation outreach |
| Lost | Last order > 180 days ago — low priority, high difficulty |

**At Risk** and **Lost** customers generate their own segment
rows in the Segment Follow-Up tab with specific reactivation goals:

**At Risk goal:** Re-engage before they're gone. Ask what
happened, offer a comeback incentive.

**Lost goal:** Win-back campaign. Lower expectation — if they
don't respond, skip and move on.

---

### Segment Follow-Up data model

No new table needed. The existing `follow_ups` table gains two
new columns:

```
segment           enum('champion','loyal','top_spender',
                       'at_risk','lost', null)
                  — calculated and updated on every import
                    alongside the RFM recalculation
last_segment_at   date — when the segment was last assigned
```

And `customers` table gains:
```
rfm_r             tinyint  nullable (1–4)
rfm_f             tinyint  nullable (1–4)
rfm_m             tinyint  nullable (1–4)
rfm_score         string   nullable — e.g. "443", "312"
rfm_segment       enum('champion','loyal','top_spender',
                       'new','repeat','at_risk','lost')
is_top_spender    boolean  default false
                  — true if total_spend >= 1_500_000,
                    independent of other segment assignment
```

---

### Segment Follow-Up UI (Tab 2)

**Filter bar:**
- Platform (all / Shopee / TikTok)
- Segment (all / Champions / Loyal / At Risk / Lost)
- Top Spender only toggle (checkbox)
- Last Contact (dropdown: belum pernah / > 30 hari / > 60 hari)
- Customer search

**Table columns:**
No | Nama Pelanggan | Platform | Segmen | RFM Score |
Top Spender | Total Order | Total Spend | Last Order |
Last Contact | Status | Catatan | Aksi

**RFM Score column:** Display as "4-4-3" (R-F-M) in monospace
font (JetBrains Mono / Geist Mono). Color the digits:
R digit = recency color (green if 4, amber if 3, red if 1–2),
F and M in body color.

**Top Spender column:** 💎 diamond icon badge if `is_top_spender`,
empty otherwise.

**Segmen pill colors:**
- Champion → gold/amber bg (#fef3c7) text (#92400e)
- Loyal → purple bg (#ede9fe) text (#5b21b6)
- At Risk → red bg (#ffdad6) text (#93000a)
- Lost → gray bg (#e0e3e3) text (#3f4949)
- (Top Spender is a badge, not a segment pill here)

**Default sort:** Champions first, then Loyal, then At Risk,
then Lost. Within each segment, sort by last_contact_at
ascending (longest since contact → top of queue).

**Aksi column:** Same "Buka Chat" button — platform icon + "Chat".

---

## E. CustomerTagService Rewrite

The original `CustomerTagService::recalculateAll()` is replaced
with `CustomerRFMService` with the following methods:

```php
class CustomerRFMService
{
    // Main entry point — called after every import
    public function recalculateAll(): array
    // Returns ['customers_updated' => int, 'segments' => [...counts]]

    // Calculate R, F, M scores for one customer
    private function scoreCustomer(Customer $c): array
    // Returns ['r' => int, 'f' => int, 'm' => int, 'score' => string]

    // Assign segment from scores
    private function assignSegment(int $r, int $f, int $m): string

    // Flag Top Spender
    private function flagTopSpender(Customer $c): bool

    // Also recalculate lifecycle tag (New/Repeat/VIP/At Risk/Lost)
    private function assignLifecycleTag(Customer $c): string
}
```

**Segment assignment logic** (priority order, first match wins):
```
Champion  → R >= 3 AND F >= 3 AND M >= 3
Loyal     → F >= 3 AND M >= 2 (any R)
At Risk   → last_order_at between 90–180 days ago
Lost      → last_order_at > 180 days ago
New       → total_orders == 1
(else)    → Repeat
```

**Top Spender flag** (independent of segment):
```
is_top_spender = total_spend >= 1_500_000
```

Run inside chunked DB transaction (500 customers per chunk).

---

## F. Excel Import — New Columns to Parse

Add these columns to the import parsers:

**Shopee additional columns:**
| Excel Header | DB Field | Notes |
|---|---|---|
| Status Pengiriman | delivery_status | raw string |
| Tanggal Pesanan Selesai | delivery_date | parse as date |
| Tanggal Pengiriman | shipped_date | parse as date |

**TikTok Shop additional columns:**
| Excel Header | DB Field | Notes |
|---|---|---|
| Delivery Status | delivery_status | raw string |
| Delivery Date | delivery_date | parse as date |
| Shipped Time | shipped_date | parse as date |

> **Fallback:** If these columns are absent from a file,
> import still succeeds. The order_followup rows for 'd14'
> and 'd35' simply won't be created for that batch.
> Show a warning in the import summary:
> "Kolom tanggal pengiriman tidak ditemukan —
> follow-up otomatis tidak dibuat untuk batch ini."

---

## G. Summary of All Schema Changes

### Modified tables:
- `orders`: add `delivery_status`, `delivery_date`, `shipped_date`
- `customers`: add `rfm_r`, `rfm_f`, `rfm_m`, `rfm_score`,
  `rfm_segment`, `is_top_spender`
- `follow_ups`: add `segment`, `last_segment_at`

### New table:
- `order_followups`: journey-based follow-up tasks per order
  per touchpoint

### Removed concept:
- WhatsApp deep-links (`wa.me`) — replaced with platform chat
  deep-links

---

## H. Decisions Made in This Amendment

| Decision | Rationale |
|---|---|
| Contact via platform chat, not WhatsApp | Correct channel for marketplace CRM; in-platform chat keeps conversation history visible in Seller Center |
| MarketPulse as task queue, not messaging tool | Avoids platform API complexity in v1; staff retains full control of message tone |
| Journey follow-up as separate table (`order_followups`) | Order-level granularity needed; one customer can have multiple active touchpoints simultaneously |
| Top Spender as badge not segment | It's a signal, not a task trigger; doesn't warrant its own follow-up workflow |
| RFM thresholds as starting values, not locked | Real data from first import will tell us if the distribution makes sense |
| Keep lifecycle tags alongside RFM segments | Lifecycle tags (New/Repeat/At Risk/Lost) answer "where is this customer in their journey"; RFM answers "how valuable are they" — different questions |

---

## I. Notification System

### Overview
In-app notification system. Staff sees overdue follow-up alerts
via the bell icon in the top header. No browser push, no email —
in-app only. Triggered once daily at 08:00 WIB by a Laravel
scheduled command.

### New table: `notifications`

```
id              bigint PK
user_id         FK → users.id, cascade delete
type            string — 'overdue_followup' (only type in v1)
title           string — short headline, e.g. "12 tugas terlambat"
body            text   — full message with breakdown
data            json   — structured payload (see below)
read_at         timestamp, nullable — null = unread
created_at, updated_at
```

**JSON payload for `overdue_followup` type:**
```json
{
  "overdue_count": 12,
  "by_touchpoint": {
    "shipped": 3,
    "d14": 5,
    "d35": 4
  },
  "redirect_url": "/follow-up?tab=perjalanan&status=pending&overdue=true"
}
```

### Scheduler

**Command:** `php artisan notifications:send-overdue-alerts`

**Schedule:** Daily at 08:00 WIB → `->dailyAt('08:00')` with
`->timezone('Asia/Jakarta')` in `app/Console/Kernel.php`.

**Logic:**
```
1. Query order_followups:
     status = 'pending' AND due_date < CURDATE()
   Group by touchpoint to get counts.

2. If total overdue count = 0 → exit, nothing to notify.

3. For each active user (all admin + staff):
   a. Check if a notification already exists for this user
      today (created_at::date = today AND type = 'overdue_followup').
   b. If already sent today → skip (idempotent).
   c. If not sent → insert one notifications row.

4. Log summary to storage/logs/notifications.log:
   "[2026-05-18 08:00:01] Sent overdue alerts: 12 tasks,
    3 users notified."
```

**Cleanup command:** `php artisan notifications:cleanup`
Schedule: weekly (Mondays 00:00 WIB).
Deletes notifications where `read_at IS NOT NULL`
AND `created_at < now() - 7 days`.

### API Routes

```
GET  /api/notifications
     Returns: unread notifications for auth user, max 20, desc order.
     Response: { notifications: [...], unread_count: int }

PATCH /api/notifications/{id}/read
     Marks single notification as read.
     Sets read_at = now().

PATCH /api/notifications/read-all
     Marks all unread notifications for auth user as read.
```

### Frontend Behaviour

**Bell badge:** Appears when `unread_count > 0`. Dot only, no count
label. Polled every 5 minutes via `setInterval` + fetch to
`GET /api/notifications` (lightweight, no WebSockets in v1).

**Dropdown:** Opens on bell click, closes on outside click or
pressing Escape. Shows max 5 notifications in the scrollable list;
"Lihat semua" footer link opens `/follow-up` pre-filtered.

**Mark as read:** Clicking any notification row fires
`PATCH /api/notifications/{id}/read` and removes the unread
indicator from that row inline (no page reload).

**Redirect on click:** Clicking a notification navigates to
`data.redirect_url` from the JSON payload.

### Schema Summary Addition
- `notifications` table (new)
