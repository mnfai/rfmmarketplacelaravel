<x-app-layout>
    <x-slot name="title">Follow Up Pelanggan</x-slot>

    <div class="flex items-start justify-between" style="gap:16px;">
        <div>
            <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Follow Up Pelanggan</h1>
            <p style="font-size:14px;color:#3f4949;margin-top:4px;">Kelola tindak lanjut berdasarkan pengiriman dan segmen pelanggan</p>
        </div>
        <a href="{{ route('follow-up.export', ['tab' => $tab] + request()->query()) }}" class="ds-btn-secondary">
            @include('components.lucide', ['icon' => 'download', 'size' => 16, 'color' => '#3f4949'])
            Export .xlsx
        </a>
    </div>

    {{-- Tab bar --}}
    <div style="margin-top:16px;">
        <div class="tab-bar">
            <a href="{{ route('follow-up.index', ['tab' => 'perjalanan'] + request()->except(['tab','jpage','spage'])) }}" class="tab-item {{ $tab === 'perjalanan' ? 'active' : '' }}">
                Perjalanan Pesanan
                <span class="tab-badge" style="background:#ffdad6;color:#93000a;">{{ $overdueCount }} pending</span>
            </a>
            <a href="{{ route('follow-up.index', ['tab' => 'segmen'] + request()->except(['tab','jpage','spage'])) }}" class="tab-item {{ $tab === 'segmen' ? 'active' : '' }}">
                Segmen Pelanggan
                <span class="tab-badge" style="background:#fef3c7;color:#92400e;">{{ $championCount }} Champions</span>
            </a>
        </div>
    </div>

    @if($tab === 'perjalanan')
        @include('follow-up.partials.journey', ['items' => $journeyItems])
    @else
        @include('follow-up.partials.segment', ['items' => $segmentItems])
    @endif
</x-app-layout>
