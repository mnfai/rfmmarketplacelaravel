{{-- Tab 1: Perjalanan Pesanan --}}
<form method="GET" action="{{ route('follow-up.index') }}">
    <input type="hidden" name="tab" value="perjalanan" />
    <div class="ds-card flex items-center" style="height:56px;padding:0 16px;gap:12px;margin-top:16px;">
        <select name="platform" class="ds-select" style="width:160px;">
            <option value="">Semua Platform</option>
            <option value="shopee" {{ request('platform') === 'shopee' ? 'selected' : '' }}>Shopee</option>
            <option value="tiktok" {{ request('platform') === 'tiktok' ? 'selected' : '' }}>TikTok Shop</option>
        </select>
        <select name="touchpoint" class="ds-select" style="width:200px;">
            <option value="">Semua Touchpoint</option>
            <option value="shipped" {{ request('touchpoint') === 'shipped' ? 'selected' : '' }}>📦 Paket Terkirim</option>
            <option value="d14"     {{ request('touchpoint') === 'd14'     ? 'selected' : '' }}>🕐 14 Hari Setelah Terima</option>
            <option value="d35"     {{ request('touchpoint') === 'd35'     ? 'selected' : '' }}>🔁 35 Hari Setelah Terima</option>
        </select>
        <select name="status" class="ds-select" style="width:160px;">
            <option value="">Semua Status</option>
            <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>Pending</option>
            <option value="done"     {{ request('status') === 'done'     ? 'selected' : '' }}>Selesai</option>
            <option value="skipped"  {{ request('status') === 'skipped'  ? 'selected' : '' }}>Dilewati</option>
        </select>
        <div class="relative" style="flex:1;min-width:200px;">
            <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:#6f797a;pointer-events:none;">
                @include('components.lucide', ['icon' => 'search', 'size' => 16, 'color' => '#6f797a'])
            </span>
            <input name="search" value="{{ request('search') }}" class="ds-input-search" placeholder="Cari nama pelanggan atau produk..." />
        </div>
        <button type="submit" class="ds-btn-primary">Terapkan</button>
        <a href="{{ route('follow-up.index', ['tab' => 'perjalanan']) }}" style="font-size:14px;font-weight:500;color:#3f4949;text-decoration:none;padding:0 8px;">Reset</a>
    </div>
</form>

<div x-data="journeyTable()" style="margin-top:8px;">
    {{-- Bulk bar --}}
    <div x-show="selected.length > 0" class="bulk-bar" style="margin-bottom:8px;">
        @include('components.lucide', ['icon' => 'check-square', 'size' => 18, 'color' => '#97e6ec'])
        <span style="font-size:14px;font-weight:500;color:#97e6ec;" x-text="selected.length + ' dipilih'"></span>
        <div style="flex:1;"></div>
        <span style="font-size:14px;color:#97e6ec;">Tandai sebagai</span>
        <select x-model="bulkStatus" style="height:32px;padding:0 28px 0 12px;background:#ffffff;color:#181c1d;border:0;border-radius:2px;font-size:14px;font-weight:500;appearance:none;cursor:pointer;background-image:url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%233f4949\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><polyline points=\'6 9 12 15 18 9\'/></svg>');background-repeat:no-repeat;background-position:right 8px center;background-size:14px;" style="width:130px;">
            <option value="done">Selesai</option>
            <option value="skipped">Dilewati</option>
            <option value="pending">Pending</option>
        </select>
        <button @click="applyBulk()" style="height:32px;padding:0 14px;background:#ffffff;color:#004f54;border:0;border-radius:2px;font-size:14px;font-weight:500;cursor:pointer;">Terapkan</button>
        <button @click="selected=[]" style="background:transparent;color:#97e6ec;font-size:14px;font-weight:500;border:0;cursor:pointer;padding:0 4px;">Batal</button>
    </div>

    <div class="ds-card" style="padding:0;">
        <div style="overflow-x:auto;">
            <table class="ds-table" style="min-width:1300px;">
                <thead>
                    <tr>
                        <th style="width:44px;"><input type="checkbox" class="ds-checkbox" @change="toggleAll($event.target.checked)" :indeterminate.prop="selected.length > 0 && selected.length < {{ $items->count() }}" /></th>
                        <th style="width:40px;">No</th>
                        <th>Nama Pelanggan</th>
                        <th style="width:90px;">Platform</th>
                        <th>Produk</th>
                        <th style="width:170px;">Touchpoint</th>
                        <th style="width:110px;">Due Date</th>
                        <th style="width:140px;">Hari Tersisa</th>
                        <th style="width:150px;">Status</th>
                        <th style="width:220px;">Catatan</th>
                        <th style="width:120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $i => $item)
                    @php
                        $daysLeft  = today()->diffInDays($item->due_date, false);
                        $isDone    = $item->status === 'done';
                        $isSkipped = $item->status === 'skipped';
                        $isMuted   = $isDone || $isSkipped;
                        $tp = ['shipped'=>['bg'=>'#d6e0f4','color'=>'#1a3a7a','label'=>'Paket Terkirim'],'d14'=>['bg'=>'#fef3c7','color'=>'#92400e','label'=>'14 Hari'],'d35'=>['bg'=>'#d4edda','color'=>'#155724','label'=>'35 Hari']][$item->touchpoint] ?? ['bg'=>'#e0e3e3','color'=>'#3f4949','label'=>$item->touchpoint];
                        $st = ['pending'=>['bg'=>'#ffdad6','color'=>'#93000a','label'=>'Pending'],'done'=>['bg'=>'#d4edda','color'=>'#155724','label'=>'Selesai'],'skipped'=>['bg'=>'#e0e3e3','color'=>'#3f4949','label'=>'Dilewati']][$item->status] ?? ['bg'=>'#e0e3e3','color'=>'#3f4949','label'=>$item->status];
                        $chatUrl = $item->platform === 'shopee'
                            ? 'https://seller.shopee.co.id/portal/chat?username=' . urlencode($item->customer_username)
                            : 'https://seller-id.tiktok.com/message?username=' . urlencode($item->customer_username);
                    @endphp
                    <tr :class="selected.includes({{ $item->id }}) ? 'is-selected' : ''" class="{{ $isMuted ? 'is-muted' : '' }}"
                        x-data="journeyRow({{ $item->id }}, '{{ $item->status }}', '{{ addslashes($item->notes ?? '') }}')">
                        <td><input type="checkbox" class="ds-checkbox" :checked="selected.includes({{ $item->id }})" @change="toggleOne({{ $item->id }}, $event.target.checked)" /></td>
                        <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#6f797a;">{{ $items->firstItem() + $i }}</td>
                        <td>
                            <div style="line-height:1.25;">
                                <div style="font-weight:500;color:{{ $isMuted ? '#3f4949' : '#181c1d' }};">{{ $item->customer_name ?? $item->customer_username }}</div>
                                <div style="font-size:12px;color:#6f797a;">{{ $item->customer_username }}</div>
                            </div>
                        </td>
                        <td><span class="platform-badge {{ $item->platform }}">{{ $item->platform === 'shopee' ? 'S' : 'T' }}</span></td>
                        <td><span style="display:inline-block;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:{{ $isMuted ? '#3f4949' : '#181c1d' }};" title="{{ $item->product_name }}">{{ $item->product_name }}</span></td>
                        <td>
                            <span class="pill" style="background:{{ $tp['bg'] }};color:{{ $tp['color'] }};gap:6px;">{{ $tp['label'] }}</span>
                        </td>
                        <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#3f4949;">@idDate($item->due_date)</td>
                        <td>
                            @if($daysLeft < 0)
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;font-weight:600;color:#ba1a1a;">Terlambat {{ abs((int)$daysLeft) }} hari</span>
                            @elseif($daysLeft == 0)
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;font-weight:600;color:#6e3815;">Hari ini</span>
                            @elseif($daysLeft <= 3)
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;font-weight:500;color:#3f4949;">{{ (int)$daysLeft }} hari lagi</span>
                            @else
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#6f797a;">{{ (int)$daysLeft }} hari lagi</span>
                            @endif
                        </td>
                        <td style="position:relative;">
                            <div class="flex items-center">
                                <button @click="open=!open" class="status-pill" :style="getStatusStyle(status)">
                                    <span x-text="getStatusLabel(status)"></span>
                                    @include('components.lucide', ['icon' => 'chevron-down', 'size' => 12, 'color' => 'currentColor'])
                                </button>
                                <span x-show="saved" class="saved-toast" style="display:inline-flex;">
                                    @include('components.lucide', ['icon' => 'check', 'size' => 12, 'color' => '#15803d'])
                                    Tersimpan
                                </span>
                            </div>
                            <div x-show="open" @click.outside="open=false" style="position:absolute;z-index:30;min-width:200px;background:#ffffff;border:1px solid #bec8c9;border-radius:2px;box-shadow:0 4px 16px rgba(24,28,29,.1);padding:4px 0;top:46px;left:12px;">
                                @foreach([['pending','Pending','#ffdad6','#93000a','#ba1a1a'],['done','Selesai','#d4edda','#155724','#15803d'],['skipped','Dilewati','#e0e3e3','#3f4949','#6f797a']] as [$val,$label,$bg,$color,$dot])
                                <div @click="setStatus('{{ $val }}')" style="height:36px;display:flex;align-items:center;padding:0 12px;gap:10px;font-size:14px;color:#181c1d;cursor:pointer;" onmouseover="this.style.background='#f1f4f4'" onmouseout="this.style.background='transparent'">
                                    <span style="width:10px;height:10px;border-radius:12px;background:{{ $dot }};flex-shrink:0;"></span>
                                    {{ $label }}
                                </div>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <input class="note-input" placeholder="Tambah catatan..." x-model="note" @blur="saveNote()" />
                        </td>
                        <td>
                            <a href="{{ $chatUrl }}" target="_blank" rel="noopener" class="chat-btn">
                                <span class="platform-badge {{ $item->platform }} sm">{{ $item->platform === 'shopee' ? 'S' : 'T' }}</span>
                                Chat
                                @include('components.lucide', ['icon' => 'external-link', 'size' => 12, 'color' => '#6f797a'])
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="11" style="text-align:center;padding:32px;color:#6f797a;">Tidak ada tugas follow-up</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center justify-between" style="margin-top:16px;">
        <span style="font-size:12px;color:#3f4949;">
            Menampilkan <span style="color:#181c1d;font-weight:500;">{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</span> dari <span style="color:#181c1d;font-weight:500;">{{ number_format($items->total(), 0, ',', '.') }}</span> tugas
        </span>
        <div class="flex items-center" style="gap:6px;">
            @if($items->onFirstPage())
                <button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#bec8c9'])</button>
            @else
                <a href="{{ $items->previousPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#181c1d'])</a>
            @endif
            @foreach($items->getUrlRange(1, min(3, $items->lastPage())) as $page => $url)
                <a href="{{ $url }}" class="page-btn {{ $page == $items->currentPage() ? 'active' : '' }}">{{ $page }}</a>
            @endforeach
            @if($items->lastPage() > 3)
                <span style="width:24px;height:32px;display:inline-flex;align-items:center;justify-content:center;color:#6f797a;">…</span>
                <a href="{{ $items->url($items->lastPage()) }}" class="page-btn">{{ $items->lastPage() }}</a>
            @endif
            @if($items->hasMorePages())
                <a href="{{ $items->nextPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#181c1d'])</a>
            @else
                <button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#bec8c9'])</button>
            @endif
        </div>
    </div>
</div>

<script>
function mpToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;padding:10px 16px;border-radius:2px;font-size:13px;font-weight:500;box-shadow:0 4px 12px rgba(0,0,0,.12);transition:opacity 300ms;`;
    t.style.background = type === 'success' ? '#d4edda' : '#ffdad6';
    t.style.color      = type === 'success' ? '#155724' : '#93000a';
    document.body.appendChild(t);
    setTimeout(() => t.style.opacity = '0', 2000);
    setTimeout(() => t.remove(), 2350);
}

const JOURNEY_STATUS = {
    pending:  { bg: '#ffdad6', color: '#93000a', label: 'Pending'  },
    done:     { bg: '#d4edda', color: '#155724', label: 'Selesai'  },
    skipped:  { bg: '#e0e3e3', color: '#3f4949', label: 'Dilewati' },
};

// Outer table component — handles bulk selection only
function journeyTable() {
    return {
        selected: [],
        bulkStatus: 'done',
        toggleAll(checked) { this.selected = checked ? [{{ $items->pluck('id')->join(',') }}] : []; },
        toggleOne(id, checked) { checked ? this.selected.push(id) : (this.selected = this.selected.filter(i => i !== id)); },
        async applyBulk() {
            if (!this.selected.length) return;
            try {
                const res  = await fetch('/follow-up/bulk', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({ ids: this.selected, status: this.bulkStatus, type: 'journey' })
                });
                const data = await res.json();
                if (data.success) {
                    mpToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    mpToast(data.message || 'Gagal memperbarui', 'error');
                }
            } catch(e) {
                mpToast('Terjadi kesalahan jaringan', 'error');
            }
        },
    };
}

// Per-row component — handles status save, note save, display helpers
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
</script>
