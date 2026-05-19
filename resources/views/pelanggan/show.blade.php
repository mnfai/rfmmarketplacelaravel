<x-app-layout>
    <x-slot name="title">{{ $customer->display_name }}</x-slot>

    <div class="flex items-center" style="gap:8px;margin-bottom:16px;">
        <a href="{{ route('pelanggan.index') }}" style="font-size:14px;color:#004f54;text-decoration:none;">← Pelanggan</a>
    </div>

    @php
        $tagC = ['new'=>'pill-new','repeat'=>'pill-repeat','vip'=>'pill-vip','at_risk'=>'pill-atrisk','lost'=>'pill-lost'];
        $tagL = ['new'=>'New','repeat'=>'Repeat','vip'=>'VIP','at_risk'=>'At Risk','lost'=>'Lost'];
        $segC = ['champion'=>'pill-champion','loyal'=>'pill-loyal','at_risk'=>'pill-atrisk','lost'=>'pill-lost'];
        $segL = ['champion'=>'Champion','loyal'=>'Loyal','at_risk'=>'At Risk','lost'=>'Lost','new'=>'New','repeat'=>'Repeat'];
        $ini  = $customer->name
            ? strtoupper(collect(explode(' ', $customer->name))->take(2)->map(fn($w) => isset($w[0]) ? $w[0] : '')->implode(''))
            : strtoupper(substr($customer->username, 0, 2));
    @endphp

    {{-- Customer header --}}
    <div class="ds-card" style="padding:24px;">
        <div class="flex items-start" style="gap:20px;">
            <div class="flex items-center justify-center shrink-0" style="width:56px;height:56px;border-radius:12px;background:#97e6ec;color:#01696f;font-weight:700;font-size:20px;">{{ $ini }}</div>
            <div style="flex:1;">
                <div class="flex items-center" style="gap:12px;">
                    <h1 style="font-size:24px;font-weight:600;color:#181c1d;">{{ $customer->display_name }}</h1>
                    <span class="platform-badge {{ $customer->platform }}">{{ $customer->platform === 'shopee' ? 'S' : 'T' }}</span>
                    <span class="pill {{ $tagC[$customer->tag] ?? 'pill-new' }}">{{ $tagL[$customer->tag] ?? 'New' }}</span>
                    @if($customer->is_top_spender)
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l4 6-10 13L2 9Z"/><path d="M11 3 8 9l4 13 4-13-3-6"/><path d="M2 9h20"/></svg>
                    @endif
                </div>
                <div style="font-size:14px;color:#3f4949;margin-top:4px;">@{{ $customer->username }}</div>
                @if($customer->phone)
                    <div style="font-size:14px;color:#3f4949;margin-top:2px;">{{ $customer->phone }}</div>
                @endif
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;text-align:right;">
                <div>
                    <div style="font-size:12px;color:#3f4949;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Total Order</div>
                    <div style="font-size:24px;font-weight:700;color:#181c1d;font-variant-numeric:tabular-nums;margin-top:4px;">{{ number_format($customer->total_orders) }}</div>
                </div>
                <div>
                    <div style="font-size:12px;color:#3f4949;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Total Spend</div>
                    <div style="font-size:20px;font-weight:700;color:#181c1d;font-variant-numeric:tabular-nums;margin-top:4px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">@rupiah($customer->total_spend)</div>
                </div>
                <div>
                    <div style="font-size:12px;color:#3f4949;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Last Order</div>
                    <div style="font-size:16px;font-weight:600;color:#181c1d;margin-top:4px;">@idDate($customer->last_order_at)</div>
                </div>
            </div>
        </div>

        @if($customer->rfm_score)
        <div style="margin-top:20px;padding-top:20px;border-top:1px solid #bec8c9;display:flex;align-items:center;gap:24px;">
            <div>
                <span style="font-size:12px;color:#3f4949;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;">RFM Score</span>
                <div style="margin-top:4px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:600;font-size:18px;">
                    @php $rfmColors = ['4'=>'#01696f','3'=>'#3f4949','2'=>'#6e3815','1'=>'#ba1a1a']; @endphp
                    @foreach(str_split($customer->rfm_score) as $i => $digit)
                        @if($i > 0)<span style="color:#bec8c9;margin:0 2px;">-</span>@endif
                        <span style="color:{{ $rfmColors[$digit] ?? '#3f4949' }};">{{ $digit }}</span>
                    @endforeach
                </div>
            </div>
            @if($customer->rfm_segment)
            <span class="pill {{ match($customer->rfm_segment) { 'champion'=>'pill-champion', 'loyal'=>'pill-loyal', 'at_risk'=>'pill-atrisk', 'lost'=>'pill-lost', default=>'pill-new' } }}">
                {{ $segL[$customer->rfm_segment] ?? ucfirst($customer->rfm_segment) }}
            </span>
            @endif
        </div>
        @endif
    </div>

    {{-- Order history --}}
    <div class="ds-card" style="margin-top:16px;padding:0;">
        <div style="padding:20px 20px 16px;"><h3 style="font-size:20px;font-weight:600;color:#181c1d;">Riwayat Pesanan</h3></div>
        <div style="overflow-x:auto;">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Produk</th>
                        <th style="text-align:right;">Jumlah</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#3f4949;">{{ $order->order_number }}</td>
                        <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $order->product_name }}</td>
                        <td style="text-align:right;font-weight:500;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">@rupiah($order->total_amount)</td>
                        <td style="color:#3f4949;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">@idDate($order->ordered_at)</td>
                        <td style="font-size:13px;color:#3f4949;">{{ $order->order_status }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center;padding:32px;color:#6f797a;">Belum ada pesanan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
