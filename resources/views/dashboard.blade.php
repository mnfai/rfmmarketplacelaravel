<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="flex items-start justify-between" style="gap:16px;">
        <div>
            <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Dashboard</h1>
            <p style="font-size:14px;color:#3f4949;margin-top:4px;">Ringkasan performa — <span style="color:#181c1d;font-weight:500;">{{ $monthLabel }}</span></p>
        </div>
    </div>

    @php
        function pct($curr, $prev) {
            if (!$prev) return null;
            return round((($curr - $prev) / $prev) * 100, 1);
        }
        $kpis = [
            ['label' => 'TOTAL PELANGGAN',  'icon' => 'users',        'value' => number_format($totalCustomers, 0, ',', '.'), 'delta' => pct($totalCustomers, $prevCustomers)],
            ['label' => 'TOTAL PESANAN',    'icon' => 'shopping-bag', 'value' => number_format($ordersThisMonth, 0, ',', '.'), 'delta' => pct($ordersThisMonth, $ordersPrevMonth)],
            ['label' => 'TOTAL PENDAPATAN', 'icon' => 'wallet',       'value' => \App\Helpers\BladeHelpers::rupiahShort((int)$revenueThisMonth), 'delta' => pct($revenueThisMonth, $revenuePrevMonth)],
            ['label' => 'PELANGGAN REPEAT', 'icon' => 'repeat',       'value' => number_format($repeatThisMonth, 0, ',', '.'), 'delta' => pct($repeatThisMonth, $repeatPrevMonth)],
        ];
    @endphp

    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-top:24px;">
        @foreach($kpis as $kpi)
        <div class="ds-card" style="padding:20px;">
            <div class="flex items-start justify-between">
                <span style="font-size:12px;font-weight:600;color:#3f4949;letter-spacing:0.04em;text-transform:uppercase;">{{ $kpi['label'] }}</span>
                <span class="flex items-center justify-center shrink-0" style="width:32px;height:32px;background:#e6f7f8;border-radius:2px;">
                    @include('components.lucide', ['icon' => $kpi['icon'], 'size' => 18, 'color' => '#01696f'])
                </span>
            </div>
            <div style="font-size:30px;font-weight:700;letter-spacing:-0.02em;color:#181c1d;margin-top:8px;font-variant-numeric:tabular-nums;">{{ $kpi['value'] }}</div>
            <div class="flex items-center" style="gap:6px;margin-top:4px;">
                @if($kpi['delta'] !== null)
                    @php $up = $kpi['delta'] >= 0; @endphp
                    <svg width="10" height="10" viewBox="0 0 10 10"><polygon points="{{ $up ? '5,1 9,9 1,9' : '1,1 9,1 5,9' }}" fill="{{ $up ? '#15803d' : '#ba1a1a' }}" /></svg>
                    <span style="font-size:12px;color:{{ $up ? '#15803d' : '#ba1a1a' }};font-weight:500;">{{ $up ? '+' : '' }}{{ $kpi['delta'] }}%</span>
                    <span style="font-size:12px;color:#3f4949;">dari bulan lalu</span>
                @else
                    <span style="font-size:12px;color:#3f4949;">—</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:16px;margin-top:24px;">
        <div style="grid-column:span 8/span 8;">
            <div class="ds-card" style="padding:20px;">
                <div class="flex items-center justify-between">
                    <h3 style="font-size:20px;font-weight:600;color:#181c1d;">Pendapatan 6 Bulan Terakhir</h3>
                    <div class="flex items-center" style="gap:8px;">
                        <span style="width:10px;height:10px;border-radius:2px;background:#004f54;display:inline-block;"></span>
                        <span style="font-size:12px;color:#3f4949;">Pendapatan</span>
                    </div>
                </div>
                <div style="margin-top:16px;height:280px;"><canvas id="revenueChart"></canvas></div>
            </div>

            <div class="ds-card" style="margin-top:16px;padding:0;">
                <div class="flex items-center justify-between" style="padding:20px 20px 16px;">
                    <h3 style="font-size:20px;font-weight:600;color:#181c1d;">10 Pesanan Terbaru</h3>
                    <a href="{{ route('pelanggan.index') }}" style="font-size:12px;color:#004f54;font-weight:500;text-decoration:none;">Lihat semua →</a>
                </div>
                <div style="overflow-x:auto;">
                    <table class="ds-table">
                        <thead><tr><th>No. Pesanan</th><th>Pelanggan</th><th>Platform</th><th style="text-align:right;">Jumlah</th><th>Tanggal</th><th>Stage</th></tr></thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                            @php
                                $customer = \App\Models\Customer::where('username', $order->customer_username)->where('platform', $order->platform)->first();
                                $tag = $customer?->tag ?? 'new';
                                $tagC = ['new'=>'pill-new','repeat'=>'pill-repeat','vip'=>'pill-vip','at_risk'=>'pill-atrisk','lost'=>'pill-lost'];
                                $tagL = ['new'=>'New','repeat'=>'Repeat','vip'=>'VIP','at_risk'=>'At Risk','lost'=>'Lost'];
                            @endphp
                            <tr>
                                <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;color:#3f4949;">{{ $order->order_number }}</td>
                                <td>
                                    <div style="display:flex;flex-direction:column;line-height:1.25;">
                                        <span style="color:#181c1d;font-weight:500;">{{ $order->customer_name ?? $order->customer_username }}</span>
                                        <span style="font-size:12px;color:#3f4949;">{{ $order->customer_username }}</span>
                                    </div>
                                </td>
                                <td><span class="platform-badge {{ $order->platform }}">{{ $order->platform === 'shopee' ? 'S' : 'T' }}</span></td>
                                <td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:500;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">@rupiah($order->total_amount)</td>
                                <td style="color:#3f4949;">@idDate($order->ordered_at)</td>
                                <td><span class="pill {{ $tagC[$tag] ?? 'pill-new' }}">{{ $tagL[$tag] ?? 'New' }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" style="text-align:center;padding:32px;color:#6f797a;">Belum ada pesanan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="grid-column:span 4/span 4;">
            <div class="ds-card" style="padding:20px;">
                <h3 style="font-size:20px;font-weight:600;color:#181c1d;">Distribusi Platform</h3>
                <div style="position:relative;margin-top:16px;height:200px;">
                    <canvas id="platformChart"></canvas>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                        <span style="font-size:12px;color:#3f4949;">Total</span>
                        <span style="font-size:24px;font-weight:600;color:#181c1d;">{{ number_format($platformTotal, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div style="margin-top:16px;display:flex;flex-direction:column;gap:12px;">
                    @foreach([['Shopee','#EE4D2D',$shopeeCount],['TikTok Shop','#000000',$tiktokCount]] as [$pName,$pColor,$pCnt])
                    <div class="flex items-center justify-between">
                        <div class="flex items-center" style="gap:10px;">
                            <span style="width:12px;height:12px;background:{{ $pColor }};border-radius:2px;display:inline-block;"></span>
                            <span style="font-size:14px;color:#181c1d;">{{ $pName }}</span>
                        </div>
                        <span style="font-size:14px;font-weight:500;color:#181c1d;font-variant-numeric:tabular-nums;">{{ $platformTotal > 0 ? round($pCnt / $platformTotal * 100) : 0 }}%</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="ds-card" style="margin-top:16px;padding:20px;">
                <h3 style="font-size:20px;font-weight:600;color:#181c1d;">Top 5 Pelanggan</h3>
                <div style="margin-top:16px;">
                    @forelse($topCustomers as $i => $c)
                    @php
                        $ini = $c->name ? strtoupper(collect(explode(' ', $c->name))->take(2)->map(fn($w) => isset($w[0]) ? $w[0] : '')->implode('')) : strtoupper(substr($c->username, 0, 2));
                        $tag = $c->tag;
                        $tagC = ['new'=>'pill-new','repeat'=>'pill-repeat','vip'=>'pill-vip','at_risk'=>'pill-atrisk','lost'=>'pill-lost'];
                        $tagL = ['new'=>'New','repeat'=>'Repeat','vip'=>'VIP','at_risk'=>'At Risk','lost'=>'Lost'];
                    @endphp
                    <div class="flex items-center" style="height:56px;gap:12px;">
                        <span style="font-size:12px;font-weight:600;color:#3f4949;width:16px;text-align:center;flex-shrink:0;">{{ $i+1 }}</span>
                        <span class="flex items-center justify-center shrink-0" style="width:36px;height:36px;border-radius:12px;background:#97e6ec;color:#01696f;font-weight:600;font-size:13px;">{{ $ini }}</span>
                        <div style="flex:1;min-width:0;line-height:1.2;">
                            <div style="font-size:14px;font-weight:500;color:#181c1d;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $c->display_name }}</div>
                            <span class="pill {{ $tagC[$tag] ?? 'pill-new' }}" style="margin-top:4px;font-size:11px;">{{ $tagL[$tag] ?? 'New' }}</span>
                        </div>
                        <span style="font-size:14px;font-weight:500;color:#181c1d;font-variant-numeric:tabular-nums;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;flex-shrink:0;">@rupiahShort($c->total_spend)</span>
                    </div>
                    @empty
                    <p style="font-size:14px;color:#6f797a;padding:16px 0;">Belum ada data</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const rev = @json($revenueChart);
        new Chart(document.getElementById('revenueChart'), {
            type: 'line',
            data: {
                labels: rev.map(d => d.month),
                datasets: [{
                    data: rev.map(d => d.value),
                    borderColor: '#004f54', borderWidth: 2,
                    fill: true,
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0,0,0,260);
                        g.addColorStop(0,'rgba(0,79,84,0.18)');
                        g.addColorStop(1,'rgba(0,79,84,0.02)');
                        return g;
                    },
                    tension: 0.3,
                    pointRadius: 4, pointBackgroundColor: '#004f54',
                    pointBorderColor: '#ffffff', pointBorderWidth: 2, pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (c) => 'Rp ' + new Intl.NumberFormat('id-ID').format(c.parsed.y) } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color:'#3f4949', font:{size:12} }, border:{display:false} },
                    y: {
                        grid: { color:'rgba(190,200,201,0.5)' },
                        ticks: { color:'#3f4949', font:{size:12}, callback: v => 'Rp ' + new Intl.NumberFormat('id-ID').format(v/1000000)+'jt' },
                        border: { display:false }
                    }
                }
            }
        });

        new Chart(document.getElementById('platformChart'), {
            type: 'doughnut',
            data: {
                labels: ['Shopee','TikTok'],
                datasets: [{ data: [{{ $shopeeCount }},{{ $tiktokCount }}], backgroundColor: ['#EE4D2D','#000000'], borderWidth: 0 }]
            },
            options: { responsive:true, maintainAspectRatio:false, cutout:'65%', plugins:{legend:{display:false}} }
        });
    });
    </script>
</x-app-layout>
