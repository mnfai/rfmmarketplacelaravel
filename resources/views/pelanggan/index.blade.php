<x-app-layout>
    <x-slot name="title">Pelanggan</x-slot>

    <div class="flex items-start justify-between" style="gap:16px;">
        <div>
            <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Pelanggan</h1>
            <p style="font-size:14px;color:#3f4949;margin-top:4px;">{{ number_format($totalAll, 0, ',', '.') }} pelanggan terdaftar</p>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'1']) }}" class="ds-btn-secondary">
            @include('components.lucide', ['icon' => 'download', 'size' => 16, 'color' => '#3f4949'])
            Export CSV
        </a>
    </div>

    <form method="GET" action="{{ route('pelanggan.index') }}">
        <div class="ds-card flex items-center" style="height:64px;padding:0 16px;gap:12px;margin-top:16px;">
            <div class="relative" style="flex:1;min-width:0;">
                <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:#6f797a;pointer-events:none;">
                    @include('components.lucide', ['icon' => 'search', 'size' => 16, 'color' => '#6f797a'])
                </span>
                <input type="text" name="search" value="{{ request('search') }}" class="ds-input-search" placeholder="Cari nama atau nomor HP..." />
            </div>
            <select name="platform" class="ds-select" style="width:160px;">
                <option value="">Semua Platform</option>
                <option value="shopee" {{ request('platform') === 'shopee' ? 'selected' : '' }}>Shopee</option>
                <option value="tiktok" {{ request('platform') === 'tiktok' ? 'selected' : '' }}>TikTok Shop</option>
            </select>
            <select name="stage" class="ds-select" style="width:180px;">
                <option value="">Semua Stage</option>
                <option value="new"     {{ request('stage') === 'new'     ? 'selected' : '' }}>New</option>
                <option value="repeat"  {{ request('stage') === 'repeat'  ? 'selected' : '' }}>Repeat</option>
                <option value="vip"     {{ request('stage') === 'vip'     ? 'selected' : '' }}>VIP</option>
                <option value="at_risk" {{ request('stage') === 'at_risk' ? 'selected' : '' }}>At Risk</option>
                <option value="lost"    {{ request('stage') === 'lost'    ? 'selected' : '' }}>Lost</option>
            </select>
            <button type="submit" class="ds-btn-primary">Terapkan</button>
            <a href="{{ route('pelanggan.index') }}" style="font-size:14px;font-weight:500;color:#3f4949;text-decoration:none;padding:0 8px;">Reset</a>
        </div>
    </form>

    @php
        $tagC = ['new'=>'pill-new','repeat'=>'pill-repeat','vip'=>'pill-vip','at_risk'=>'pill-atrisk','lost'=>'pill-lost'];
        $tagL = ['new'=>'New','repeat'=>'Repeat','vip'=>'VIP','at_risk'=>'At Risk','lost'=>'Lost'];
    @endphp

    @if($customers->isEmpty())
    <div class="ds-card" style="margin-top:16px;">
        <div class="flex flex-col items-center justify-center" style="padding:80px 24px;">
            @include('components.lucide', ['icon' => 'inbox', 'size' => 48, 'color' => '#bec8c9'])
            <h3 style="font-size:20px;font-weight:600;color:#181c1d;margin-top:16px;">Tidak ada pelanggan yang cocok</h3>
            <p style="font-size:14px;color:#3f4949;margin-top:4px;">Coba ubah filter pencarian</p>
        </div>
    </div>
    @else
    <div class="ds-card" style="margin-top:16px;overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th style="width:60px;">No</th>
                        <th>Nama</th>
                        <th>No. HP</th>
                        <th>Platform</th>
                        <th>Stage</th>
                        <th style="text-align:right;">Total Order</th>
                        <th style="text-align:right;">Total Spend</th>
                        <th>Last Order</th>
                        <th style="width:80px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $c)
                    <tr>
                        <td style="color:#3f4949;font-variant-numeric:tabular-nums;">{{ str_pad($customers->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if($c->name)
                                <span style="color:#181c1d;font-weight:500;">{{ $c->name }}</span>
                            @else
                                <div>
                                    <span style="color:#6f797a;">—</span>
                                    <div style="font-size:12px;color:#3f4949;">{{ $c->masked_username }}</div>
                                </div>
                            @endif
                        </td>
                        <td style="color:{{ $c->phone ? '#181c1d' : '#6f797a' }};font-variant-numeric:tabular-nums;">{{ $c->phone ?? '—' }}</td>
                        <td><span class="platform-badge {{ $c->platform }}">{{ $c->platform === 'shopee' ? 'S' : 'T' }}</span></td>
                        <td><span class="pill {{ $tagC[$c->tag] ?? 'pill-new' }}">{{ $tagL[$c->tag] ?? 'New' }}</span></td>
                        <td style="text-align:right;font-variant-numeric:tabular-nums;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">{{ number_format($c->total_orders) }}</td>
                        <td style="text-align:right;font-weight:500;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">@rupiah($c->total_spend)</td>
                        <td style="color:#3f4949;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;">@idDate($c->last_order_at)</td>
                        <td style="text-align:center;">
                            <a href="{{ route('pelanggan.show', $c->id) }}" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;border-radius:2px;color:#3f4949;cursor:pointer;text-decoration:none;" onmouseover="this.style.background='#ebeeee'" onmouseout="this.style.background='transparent'">
                                @include('components.lucide', ['icon' => 'eye', 'size' => 16, 'color' => '#3f4949'])
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="flex items-center justify-between" style="margin-top:16px;">
        <span style="font-size:12px;color:#3f4949;">
            Menampilkan <span style="color:#181c1d;font-weight:500;">{{ $customers->firstItem() }}–{{ $customers->lastItem() }}</span> dari <span style="color:#181c1d;font-weight:500;">{{ number_format($customers->total(), 0, ',', '.') }}</span> pelanggan
        </span>
        <div class="flex items-center" style="gap:6px;">
            @if($customers->onFirstPage())
                <button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#bec8c9'])</button>
            @else
                <a href="{{ $customers->previousPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-left', 'size' => 16, 'color' => '#181c1d'])</a>
            @endif

            @foreach($customers->getUrlRange(1, min(3, $customers->lastPage())) as $page => $url)
                <a href="{{ $url }}" class="page-btn {{ $page == $customers->currentPage() ? 'active' : '' }}">{{ $page }}</a>
            @endforeach

            @if($customers->lastPage() > 4)
                <span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:32px;color:#6f797a;font-size:14px;">…</span>
                <a href="{{ $customers->url($customers->lastPage()) }}" class="page-btn {{ $customers->lastPage() == $customers->currentPage() ? 'active' : '' }}">{{ $customers->lastPage() }}</a>
            @elseif($customers->lastPage() > 3)
                <a href="{{ $customers->url(4) }}" class="page-btn {{ 4 == $customers->currentPage() ? 'active' : '' }}">4</a>
            @endif

            @if($customers->hasMorePages())
                <a href="{{ $customers->nextPageUrl() }}" class="page-btn">@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#181c1d'])</a>
            @else
                <button class="page-btn" disabled>@include('components.lucide', ['icon' => 'chevron-right', 'size' => 16, 'color' => '#bec8c9'])</button>
            @endif
        </div>
    </div>
    @endif
</x-app-layout>
