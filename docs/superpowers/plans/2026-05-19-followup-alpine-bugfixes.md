# Follow-Up Alpine Bugfixes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix five verified bugs — segment tab interactions fully broken, journey note saves silently dropped, status pill not updating after save, and Alpine flash-of-unstyled-content on page load.

**Architecture:** Each Follow-Up tab partial uses Alpine.js. Segment rows use an inline `x-data` object that lacks the required methods (`getCsStyle`, `getCsLabel`, `setCs`, `saveNote`); fix by switching to the already-defined `segRow(id, cs, note)` component. Journey rows share methods with the outer `journeyTable()` via scope-chain inheritance — this works for display helpers but breaks for mutations (status visual update + saveNote is a stub); fix by switching rows to the already-defined `journeyRow(id, status, note)` component. The outer `journeyTable()` bulk-select methods stay and remain accessible via Alpine scope-chain inheritance.

**Tech Stack:** Laravel 11 Blade, Alpine.js v3, Tailwind CSS

---

## Files Modified

| File | What changes |
|------|-------------|
| `resources/css/app.css` | Add `[x-cloak]{display:none}` rule |
| `resources/views/follow-up/partials/segment.blade.php` | Row `x-data` → `segRow()`; fix `setCs`/`saveNote` call signatures |
| `resources/views/follow-up/partials/journey.blade.php` | Row `x-data` → `journeyRow()`; trim dead methods from `journeyTable()` |
| `routes/web.php` | Add `throttle:5,1` to emergency reset POST |
| `app/Services/CustomerRFMService.php` | Remove dead `assignSegment()` method |

---

## Task 1: Add `[x-cloak]` CSS rule

**Problem:** Alpine modals and dropdowns using `x-cloak` flash visible before Alpine hydrates because `[x-cloak]{display:none}` is never set.

**Files:**
- Modify: `resources/css/app.css`

- [ ] **Step 1: Add rule at top of `@layer base` block**

Open `resources/css/app.css`. After the autofill override block and before the `body` rule, add:

```css
[x-cloak] { display: none !important; }
```

Exact location — the `@layer base` block should begin:

```css
@layer base {
    /* Override Chrome/Safari autofill background */
    input:-webkit-autofill,
    ...

    [x-cloak] { display: none !important; }

    body {
```

- [ ] **Step 2: Rebuild assets**

```bash
cd "/home/mnfai/Documents/Claude Code/projectlight"
npm run build 2>&1 | tail -5
```

Expected: `✓ built in ...` with no errors.

- [ ] **Step 3: Verify**

Open `/pengaturan` in browser. Open DevTools → Elements, confirm `<div x-cloak ...>` on modals is hidden until the "Tambah Pengguna" button is clicked. No flash.

---

## Task 2: Fix segment tab — switch rows to `segRow()` component

**Problem:** Segment table rows use `x-data="{ cs, note, saved, open }"` (plain object) but call `getCsStyle(cs)`, `getCsLabel(cs)`, `setCs(val, id)`, `saveNote(id)` — none of which exist in that scope or any Alpine ancestor. The `segRow` Alpine component with all these methods is registered but never applied to rows.

**Files:**
- Modify: `resources/views/follow-up/partials/segment.blade.php` (line 68, 127, 135)

- [ ] **Step 1: Change row `x-data` to use `segRow` component**

Find line 68:
```html
<tr class="{{ $isLost ? 'is-muted' : '' }}" x-data="{ cs: '{{ $cs }}', note: '{{ addslashes($item->notes ?? '') }}', saved: false, open: false }">
```

Replace with:
```html
<tr class="{{ $isLost ? 'is-muted' : '' }}" x-data="segRow({{ $item->id }}, '{{ $cs }}', '{{ addslashes($item->notes ?? '') }}')">
```

- [ ] **Step 2: Fix `setCs` call — drop the unused second argument**

Find line 127:
```html
<div @click="setCs('{{ $val }}', {{ $item->id }})" ...>
```

Replace with:
```html
<div @click="setCs('{{ $val }}')" ...>
```

Reason: `segRow.setCs(val)` captures `id` from its closure — the second argument is silently ignored by JS but is misleading.

- [ ] **Step 3: Fix `saveNote` call — drop the unused argument**

Find line 135:
```html
<input class="note-input" placeholder="Tambah catatan..." x-model="note" @blur="saveNote({{ $item->id }})" />
```

Replace with:
```html
<input class="note-input" placeholder="Tambah catatan..." x-model="note" @blur="saveNote()" />
```

Reason: `segRow.saveNote()` captures `id` from closure; no parameter needed.

- [ ] **Step 4: Verify in browser**

Start server: `php artisan serve`

Navigate to `/follow-up?tab=segmen`. Open DevTools Console. If there are customers with segment data:
- Click a status dropdown → verify it opens with colored options
- Select a status → verify the pill updates and console shows no errors
- Type in notes field, blur → verify no console errors
- Network tab → confirm `PATCH /follow-up/segment/{id}` fires with `200` response

---

## Task 3: Fix journey tab — switch rows to `journeyRow()` component + remove empty `saveNote` stub

**Problem 1:** Journey rows inherit `getStatusLabel`, `getStatusStyle`, `setStatus` from parent `journeyTable()` scope chain — these work but `setStatus` cannot update the row's local `status` reactive variable (different Alpine scope), so the pill never changes color after saving.

**Problem 2:** `saveNote(id) {}` on `journeyTable()` is an empty stub — journey notes never save.

**Fix:** Switch rows to `x-data="journeyRow(id, status, note)"`. The `journeyRow` Alpine component is already registered and properly implements `setStatus` (including `this.status = val` update on its own scope), `saveNote`, `getStatusLabel`, `getStatusStyle`, `saved` toast. The outer `journeyTable()` bulk-select methods (`toggleAll`, `toggleOne`, `applyBulk`, `selected`) remain accessible via Alpine scope-chain inheritance from the outer `x-data="journeyTable()"` div.

**Files:**
- Modify: `resources/views/follow-up/partials/journey.blade.php` (line 81, methods in `journeyTable`)

- [ ] **Step 1: Change row `x-data` to use `journeyRow` component**

Find line 81:
```html
x-data="{ status: '{{ $item->status }}', note: '{{ addslashes($item->notes ?? '') }}', saved: false, open: false }">
```

Replace with:
```html
x-data="journeyRow({{ $item->id }}, '{{ $item->status }}', '{{ addslashes($item->notes ?? '') }}')">
```

- [ ] **Step 2: Remove dead methods from `journeyTable()` — keep bulk methods**

In the `journeyTable()` function (starts around line 178), find and remove these four methods which are now handled by `journeyRow`:

```javascript
// REMOVE these 4 methods from journeyTable():
async setStatus(val, id) { ... },   // ~5 lines
async saveNote(id) {},              // 1 line  
getStatusLabel(s) { ... },          // 1 line
getStatusStyle(s) { ... },          // 3 lines
```

The `journeyTable()` function after cleanup should contain ONLY:

```javascript
function journeyTable() {
    return {
        selected: [],
        bulkStatus: 'done',
        toggleAll(checked) { this.selected = checked ? [{{ $items->pluck('id')->join(',') }}] : []; },
        toggleOne(id, checked) { checked ? this.selected.push(id) : (this.selected = this.selected.filter(i => i !== id)); },
        async applyBulk() {
            if (!this.selected.length) return;
            await fetch('/follow-up/bulk', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ ids: this.selected, status: this.bulkStatus, type: 'journey' })
            });
            window.location.reload();
        },
    };
}
```

- [ ] **Step 3: Remove the second (dead) `journeyRow` Alpine.data script block**

Delete the entire second `<script>` block at the bottom of the file (the one containing `Alpine.data('journeyRow', ...)`). It starts with:

```html
<script>
// Per-row Alpine component for journey
document.addEventListener('alpine:init', () => {
    Alpine.data('journeyRow', (id, status, note) => ({
```

Delete from `<script>` to its closing `</script>`.

**Important:** The `JOURNEY_STATUS` const and `journeyTable()` function in the FIRST `<script>` block must stay — `journeyRow` references `JOURNEY_STATUS` and `journeyTable` handles bulk ops.

- [ ] **Step 4: Move `journeyRow` Alpine.data into the FIRST script block**

The `journeyRow` component definition needs to exist BEFORE rows render. Add it to the first `<script>` block, after the `journeyTable` function:

```javascript
document.addEventListener('alpine:init', () => {
    Alpine.data('journeyRow', (id, status, note) => ({
        id, status, note, saved: false, open: false,
        getStatusLabel(s) { return JOURNEY_STATUS[s]?.label ?? s; },
        getStatusStyle(s) {
            const st = JOURNEY_STATUS[s] ?? { bg: '#e0e3e3', color: '#3f4949' };
            return `background:${st.bg};color:${st.color};`;
        },
        async setStatus(val) {
            this.status = val; this.open = false;
            try {
                await fetch(`/follow-up/journey/${this.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ status: val })
                });
                this.saved = true; setTimeout(() => this.saved = false, 4000);
            } catch(e) {}
        },
        async saveNote() {
            try {
                await fetch(`/follow-up/journey/${this.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ notes: this.note })
                });
            } catch(e) {}
        },
    }));
});
```

- [ ] **Step 5: Verify in browser**

Navigate to `/follow-up` (default tab: perjalanan).

With real or seeded data:
- Click a status dropdown on any row → confirm it opens
- Select "Selesai" → confirm pill changes color immediately (green) without page reload
- Confirm `✓ Tersimpan` toast appears for 4 seconds
- Network tab → `PATCH /follow-up/journey/{id}` returns 200
- Type text in notes field, click elsewhere → Network tab → `PATCH /follow-up/journey/{id}` fires with `{"notes":"..."}` body

---

## Task 4: Dead code removal + emergency reset rate limiting

**Files:**
- Modify: `app/Services/CustomerRFMService.php`
- Modify: `routes/web.php`

- [ ] **Step 1: Remove unused `assignSegment()` from CustomerRFMService**

Open `app/Services/CustomerRFMService.php`. Find the `private function assignSegment(int $r, int $f, int $m): string` method (returns `'repeat'` as fallback). It is never called — `recalculateAll` calls `assignSegmentForCustomer()` directly.

Delete the entire `assignSegment` method (approx 15 lines starting with `private function assignSegment`).

- [ ] **Step 2: Add throttle to emergency reset POST route**

Open `routes/web.php`. Find:

```php
Route::get('/emergency-reset',  [EmergencyResetController::class, 'show'])->name('emergency-reset');
Route::post('/emergency-reset', [EmergencyResetController::class, 'reset'])->name('emergency-reset.post');
```

Replace with:

```php
Route::get('/emergency-reset',  [EmergencyResetController::class, 'show'])->name('emergency-reset');
Route::post('/emergency-reset', [EmergencyResetController::class, 'reset'])->name('emergency-reset.post')->middleware('throttle:5,1');
```

`throttle:5,1` = 5 attempts per 1 minute per IP.

- [ ] **Step 3: Verify routes still register cleanly**

```bash
cd "/home/mnfai/Documents/Claude Code/projectlight"
php artisan route:list 2>&1 | grep emergency
```

Expected output:
```
GET|HEAD  emergency-reset   emergency-reset › EmergencyResetController@show
POST      emergency-reset   emergency-reset.post › EmergencyResetController@reset
```

---

## Final Verification

- [ ] **Run full Blade compile to catch any syntax errors**

```bash
cd "/home/mnfai/Documents/Claude Code/projectlight"
php artisan view:clear && php artisan view:cache 2>&1
```

Expected: `Blade templates cached successfully.`

- [ ] **Smoke test: all follow-up tab interactions**

1. `/follow-up` → Tab 1: status dropdown opens, click saves, toast shows, pill updates
2. `/follow-up?tab=segmen` → Tab 2: status dropdown opens, click saves, toast shows, pill updates
3. Notes field: type text, blur → no JS errors in console
4. `/pengaturan` → "Tambah Pengguna" button → modal appears centered (no flash, no top-left anchor)
