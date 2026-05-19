{{-- Tab 2: Segmen Pelanggan --}}
<form method="GET" action="{{ route('follow-up.index') }}">
    <input type="hidden" name="tab" value="segmen" />
    <div class="ds-card flex items-center" style="height:56px;padding:0 16px;gap:12px;margin-top:16px;">
        <select name="seg_platform" class="ds-select" style="width:160px;">
            <option value="">Semua Platform</option>
            <option value="shopee" {{ request('seg_platform') === 'shopee' ? 'selected' : '' }}>Shopee</option>
            <option value="tiktok" {{ request('seg_platform') === 'tiktok' ? 'selected' : '' }}>TikTok Shop</option>
        </select>
        <select name="segment" class="ds-select" style="width:180px;">
            <option value="">Semua Segmen</option>
            <option value="champion" {{ request('segment') === 'champion' ? 'selected' : '' }}>Champion</option>
            <option value="loyal"    {{ request('segment') === 'loyal'    ? 'selected' : '' }}>Loyal</option>
            <option value="at_risk"  {{ request('segment') === 'at_risk'  ? 'selected' : '' }}>At Risk</option>
            <option value="lost"     {{ request('segment') === 'lost'     ? 'selected' : '' }}>Lost</option>
        </select>
        <label style="display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 12px;border-radius:2px;font-size:14px;font-weight:500;cursor:pointer;user-select:none;{{ request('top_spender') ? 'background:#97e6ec;border:1px solid #01696f;color:#004f54;' : 'background:#ffffff;border:1px solid #bec8c9;color:#181c1d;' }}">
            <input type="checkbox" name="top_spender" value="1" style="display:none;"
                   {{ request('top_spender') ? 'checked' : '' }}
                   onchange="this.closest('form').submit()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <path d="M6 3h12l4 6-10 13L2 9Z"/><path d="M11 3 8 9l4 13 4-13-3-6"/><path d="M2 9h20"/>
            </svg>
            Top Spender saja
        </label>
        <div class="relative" style="flex:1;min-width:200px;">
            <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:#6f797a;pointer-events:none;">
                @include('components.lucide', ['icon' => 'search', 'size' => 16, 'color' => '#6f797a'])
            </span>
            <input name="seg_search" value="{{ request('seg_search') }}" class="ds-input-search" placeholder="Cari nama pelanggan..." />
        </div>
        <button type="submit" class="ds-btn-primary">Terapkan</button>
        <a href="{{ route('follow-up.index', ['tab' => 'segmen']) }}" style="font-size:14px;font-weight:500;color:#3f4949;text-decoration:none;padding:0 8px;">Reset</a>
    </div>
</form>

<div style="margin-top:8px;">
    <div class="ds-card" style="padding:0;">
        <div style="overflow-x:auto;">
            <table class="ds-table" style="min-width:1500px;">
                <thead>
                    <tr>
                        <th style="width:40px;">No</th>
                        <th>Nama Pelanggan</th>
                        <th style="width:90px;">Platform</th>
                        <th style="width:110px;">Segmen</th>
                        <th style="width:80px;">RFM</th>
                        <th style="width:40px;text-align:center;">@include('components.lucide', ['icon' => 'gem', 'size' => 14, 'color' => '#3f4949'])</th>
                        <th style="text-align:right;width:100px;">Total Order</th>
                        <th style="text-align:right;width:150px;">Total Spend</th>
                        <th style="width:120px;">Last Order</th>
                        <th style="width:130px;">Last Contact</th>
                        <th style="width:175px;">Status</th>
                        <th style="width:220px;">Catatan</th>
                        <th style="width:120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $i => $item)
                    @php
                        $c = $item->customer;
                        $isLost = $item->segment === 'lost';
                        $segStyles = ['champion'=>['bg'=>'#fef3c7','color'=>'#92400e'],'loyal'=>['bg'=>'#ede9fe','color'=>'#5b21b6'],'at_risk'=>['bg'=>'#ffdad6','color'=>'#93000a'],'lost'=>['bg'=>'#e0e3e3','color'=>'#3f4949']];
                        $segLabels = ['champion'=>'Champion','loyal'=>'Loyal','at_risk'=>'At Risk','lost'=>'Lost'];
                        $cs = $item->contact_status;
                        $csStyles = ['belum_dihubungi'=>['bg'=>'#ffdad6','color'=>'#93000a','label'=>'Belum Dihubungi'],'sudah_dihubungi'=>['bg'=>'#d6e0f4','color'=>'#1a3a7a','label'=>'Sudah Dihubungi'],'menunggu_balasan'=>['bg'=>'#e0e3e3','color'=>'#3f4949','label'=>'Menunggu Balasan'],'terkontak'=>['bg'=>'#d4edda','color'=>'#155724','label'=>'Terkontak'],'tidak_responsif'=>['bg'=>'#ffeaa7','color'=>'#6e3815','label'=>'Tidak Responsif']];
                        $rfmColors = ['4'=>'#01696f','3'=>'#3f4949','2'=>'#6e3815','1'=>'#ba1a1a'];
                        $chatUrl = $c->platform === 'shopee'
                            ? 'https://seller.shopee.co.id/portal/chat?username=' . urlencode($c->username)
                            : 'https://seller-id.tiktok.com/message?username=' . urlencode($c->username);
                    @endphp
                    <tr class="{{ $isLost ? 'is-muted' : '' }}" x-data="segRow({{ $item->id }}, '{{ $cs }}', '{{ addslashes($item->notes ?? '') }}')">
                        <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#6f797a;">{{ $items->firstItem() + $i }}</td>
                        <td>
                            <div style="line-height:1.25;">
                                <div style="font-weight:500;color:{{ $isLost ? '#3f4949' : '#181c1d' }};">{{ $c->display_name }}</div>
                                <div style="font-size:12px;color:#6f797a;">{{ $c->masked_username }}</div>
                            </div>
                        </td>
                        <td><span class="platform-badge {{ $c->platform }}">{{ $c->platform === 'shopee' ? 'S' : 'T' }}</span></td>
                        <td>
                            @php $segSt = $segStyles[$item->segment] ?? ['bg'=>'#e0e3e3','color'=>'#3f4949']; @endphp
                            <span class="pill" style="background:{{ $segSt['bg'] }};color:{{ $segSt['color'] }};">{{ $segLabels[$item->segment] ?? $item->segment }}</span>
                        </td>
                        <td>
                            @if($c->rfm_score)
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:600;font-size:13px;">
                                @foreach(str_split($c->rfm_score) as $di => $d)
                                    @if($di > 0)<span style="color:#bec8c9;margin:0 2px;">-</span>@endif
                                    <span style="color:{{ $rfmColors[$d] ?? '#3f4949' }}">{{ $d }}</span>
                                @endforeach
                            </span>
                            @else <span style="color:#bec8c9;">—</span> @endif
                        </td>
                        <td style="text-align:center;">
                            @if($c->is_top_spender)
                                @include('components.lucide', ['icon' => 'gem', 'size' => 16, 'color' => '#f59e0b'])
                            @else
                                <span style="color:#bec8c9;">—</span>
                            @endif
                        </td>
                        <td style="text-align:right;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:500;color:#181c1d;">{{ number_format($c->total_orders) }}</td>
                        <td style="text-align:right;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:500;color:#181c1d;">@rupiah($c->total_spend)</td>
                        <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#3f4949;">@idDate($c->last_order_at)</td>
                        <td>
                            @if($item->updated_at && $item->contact_status !== 'belum_dihubungi')
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#3f4949;">@idDate($item->updated_at)</span>
                            @else
                                <span style="font-size:12px;color:#6f797a;font-style:italic;">Belum pernah</span>
                            @endif
                        </td>
                        <td style="position:relative;">
                            <div class="flex items-center">
                                <button @click="open=!open" class="status-pill" :style="getCsStyle(cs)">
                                    <span x-text="getCsLabel(cs)"></span>
                                    @include('components.lucide', ['icon' => 'chevron-down', 'size' => 12, 'color' => 'currentColor'])
                                </button>
                                <span x-show="saved" class="saved-toast" style="display:inline-flex;">
                                    @include('components.lucide', ['icon' => 'check', 'size' => 12, 'color' => '#15803d'])
                                    Tersimpan
                                </span>
                            </div>
                            <div x-show="open" @click.outside="open=false" style="position:absolute;z-index:30;min-width:200px;background:#ffffff;border:1px solid #bec8c9;border-radius:2px;box-shadow:0 4px 16px rgba(24,28,29,.1);padding:4px 0;top:46px;left:12px;">
                                @foreach([
                                    ['belum_dihubungi','Belum Dihubungi','#ba1a1a'],
                                    ['sudah_dihubungi','Sudah Dihubungi','#1a3a7a'],
                                    ['menunggu_balasan','Menunggu Balasan','#6f797a'],
                                    ['terkontak','Terkontak','#15803d'],
                                    ['tidak_responsif','Tidak Responsif','#b45309'],
                                ] as [$val,$label,$dot])
                                <div @click="setCs('{{ $val }}')" style="height:36px;display:flex;align-items:center;padding:0 12px;gap:10px;font-size:14px;color:#181c1d;cursor:pointer;" onmouseover="this.style.background='#f1f4f4'" onmouseout="this.style.background='transparent'">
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
                                <span class="platform-badge {{ $c->platform }} sm">{{ $c->platform === 'shopee' ? 'S' : 'T' }}</span>
                                Chat
                                @include('components.lucide', ['icon' => 'external-link', 'size' => 12, 'color' => '#6f797a'])
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="13" style="text-align:center;padding:32px;color:#6f797a;">Tidak ada data segmen</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center justify-between" style="margin-top:16px;">
        <span style="font-size:12px;color:#3f4949;">
            Menampilkan <span style="color:#181c1d;font-weight:500;">{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</span> dari {{ number_format($items->total(), 0, ',', '.') }} pelanggan
        </span>
        <div class="flex items-center" style="gap:6px;">
            @if($items->onFirstPage())<button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#bec8c9'])</button>
            @else<a href="{{ $items->previousPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#181c1d'])</a>@endif
            @foreach($items->getUrlRange(1, min(3, $items->lastPage())) as $page => $url)
            <a href="{{ $url }}" class="page-btn {{ $page == $items->currentPage() ? 'active' : '' }}">{{ $page }}</a>
            @endforeach
            @if($items->lastPage() > 3)<span style="width:24px;height:32px;display:inline-flex;align-items:center;justify-content:center;color:#6f797a;">…</span><a href="{{ $items->url($items->lastPage()) }}" class="page-btn">{{ $items->lastPage() }}</a>@endif
            @if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#181c1d'])</a>
            @else<button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#bec8c9'])</button>@endif
        </div>
    </div>
</div>

<script>
const CONTACT_STATUS = {
    belum_dihubungi:  { bg: '#ffdad6', color: '#93000a', label: 'Belum Dihubungi'  },
    sudah_dihubungi:  { bg: '#d6e0f4', color: '#1a3a7a', label: 'Sudah Dihubungi'  },
    menunggu_balasan: { bg: '#e0e3e3', color: '#3f4949', label: 'Menunggu Balasan' },
    terkontak:        { bg: '#d4edda', color: '#155724', label: 'Terkontak'        },
    tidak_responsif:  { bg: '#ffeaa7', color: '#6e3815', label: 'Tidak Responsif'  },
};
// Extend Alpine component per row
document.addEventListener('alpine:init', () => {
    Alpine.data('segRow', (id, cs, note) => ({
        cs, note, saved: false, open: false,
        getCsLabel(s) { return CONTACT_STATUS[s]?.label ?? s; },
        getCsStyle(s) { const st = CONTACT_STATUS[s] ?? {bg:'#e0e3e3',color:'#3f4949'}; return `background:${st.bg};color:${st.color};`; },
        async setCs(val) {
            this.cs = val; this.open = false;
            try {
                await fetch(`/follow-up/segment/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ contact_status: val })
                });
                this.saved = true; setTimeout(() => this.saved = false, 4000);
            } catch(e) {}
        },
        async saveNote() {
            try {
                await fetch(`/follow-up/segment/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ notes: this.note })
                });
                this.saved = true; setTimeout(() => this.saved = false, 4000);
            } catch(e) {}
        },
    }));
});
</script>
