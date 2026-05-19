<x-app-layout>
    <x-slot name="title">Analisis Produk</x-slot>

    <div class="flex items-start justify-between" style="gap:16px;">
        <div>
            <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Analisis Produk</h1>
            <p style="font-size:14px;color:#3f4949;margin-top:4px;">Performa produk dalam periode terpilih</p>
        </div>
        <form method="GET" action="{{ route('analisis-produk') }}" class="flex items-center" style="gap:8px;">
            @foreach([['14','14 Hari'],['30','30 Hari'],['all','Semua Data'],['custom','Custom']] as [$val,$label])
            <button type="submit" name="period" value="{{ $val }}" style="height:32px;padding:0 14px;border:1px solid #bec8c9;background:{{ $period === $val ? '#004f54' : '#ffffff' }};color:{{ $period === $val ? '#ffffff' : '#181c1d' }};font-size:12px;font-weight:600;border-radius:2px;cursor:pointer;transition:background 120ms;letter-spacing:0.02em;">{{ $label }}</button>
            @endforeach
            @if($period === 'custom')
            <input type="date" name="date_from" value="{{ $dateFrom }}" style="height:32px;border:1px solid #bec8c9;border-radius:2px;padding:0 8px;font-size:13px;color:#181c1d;" />
            <span style="color:#6f797a;">—</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" style="height:32px;border:1px solid #bec8c9;border-radius:2px;padding:0 8px;font-size:13px;color:#181c1d;" />
            <button type="submit" class="ds-btn-primary" style="height:32px;padding:0 14px;font-size:12px;">Terapkan</button>
            @endif
        </form>
    </div>

    <div class="flex flex-col" style="gap:24px;margin-top:24px;">

        {{-- Section 1: Tren Produk --}}
        <div class="ds-card" style="padding:20px;">
            <div class="flex items-center justify-between">
                <h2 style="font-size:20px;font-weight:600;color:#181c1d;">Tren Produk</h2>
                <form method="GET" action="{{ route('analisis-produk') }}" style="display:inline;">
                    <input type="hidden" name="period" value="{{ $period }}" />
                    <select name="platform" onchange="this.form.submit()" class="ds-select" style="width:140px;height:32px;font-size:13px;">
                        <option value="all"    {{ $platform === 'all'    ? 'selected' : '' }}>Semua Platform</option>
                        <option value="shopee" {{ $platform === 'shopee' ? 'selected' : '' }}>Shopee</option>
                        <option value="tiktok" {{ $platform === 'tiktok' ? 'selected' : '' }}>TikTok Shop</option>
                    </select>
                </form>
            </div>
            <div style="height:260px;margin-top:16px;"><canvas id="trendChart"></canvas></div>
        </div>

        {{-- Section 2: Top Produk --}}
        <div class="ds-card" style="padding:0;">
            <div style="padding:20px 20px 16px;">
                <h2 style="font-size:20px;font-weight:600;color:#181c1d;">Top Produk</h2>
                <p style="font-size:12px;color:#3f4949;margin-top:2px;">berdasarkan periode yang dipilih</p>
            </div>
            <table class="ds-table">
                <thead>
                    <tr>
                        <th style="width:64px;">Rank</th>
                        <th>Produk</th>
                        <th style="text-align:right;width:140px;">Total Terjual</th>
                        <th style="text-align:right;width:180px;">Total Pendapatan</th>
                        <th style="text-align:right;width:140px;">Avg per Pembeli</th>
                        <th style="text-align:right;width:130px;">Trend</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topProductsWithTrend as $i => $p)
                    <tr>
                        <td>
                            @if($i < 3)
                                @php $medalColors = ['#f59e0b','#9ca3af','#b45309']; $mc = $medalColors[$i]; @endphp
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="14" r="7" fill="{{ $mc }}" stroke="#ffffff" stroke-width="1.5"/>
                                    <path d="M7 4 L10 11 L12 9 L14 11 L17 4" stroke="{{ $mc }}" stroke-width="1.8" fill="none" stroke-linejoin="round"/>
                                    <text x="12" y="17" text-anchor="middle" font-size="9" font-weight="700" fill="#ffffff" font-family="Inter,sans-serif">{{ $i+1 }}</text>
                                </svg>
                            @else
                                <span style="color:#3f4949;font-weight:500;">{{ $i+1 }}</span>
                            @endif
                        </td>
                        <td style="font-weight:500;color:#181c1d;">{{ $p['name'] }}</td>
                        <td style="text-align:right;">
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:500;color:#181c1d;">{{ number_format($p['total_sold']) }}</span>
                            <span style="font-size:12px;color:#3f4949;margin-left:4px;">unit</span>
                        </td>
                        <td style="text-align:right;">
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:600;color:#01696f;">@rupiah($p['total_revenue'])</span>
                        </td>
                        <td style="text-align:right;">
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:500;color:#181c1d;">{{ number_format($p['avg_per_buyer'],1) }}</span>
                            <span style="font-size:12px;color:#3f4949;margin-left:4px;">unit</span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end" style="gap:8px;">
                                @php
                                    $up = $p['trend'] >= 0;
                                    $series = $p['series'];
                                    $min = min($series ?: [0]); $max = max($series ?: [1]); $span = max($max-$min,1);
                                    $w = 60; $h = 24; $pad = 2; $cnt = count($series);
                                    $pts = collect($series)->map(fn($v,$i) => round($pad + ($cnt>1?$i*($w-$pad*2)/($cnt-1):0),1).','.round($pad+(1-($v-$min)/$span)*($h-$pad*2),1))->join(' ');
                                    $stroke = $up ? '#05b169' : '#cf202f';
                                    $lastPt = explode(',', collect(explode(' ', $pts))->last());
                                @endphp
                                <svg width="{{ $w }}" height="{{ $h }}" aria-hidden="true">
                                    @if($cnt > 1)
                                    <polyline points="{{ $pts }}" fill="none" stroke="{{ $stroke }}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="{{ $lastPt[0] }}" cy="{{ $lastPt[1] }}" r="2" fill="{{ $stroke }}"/>
                                    @endif
                                </svg>
                                <span style="font-size:12px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:600;color:{{ $up ? '#05b169' : '#cf202f' }};">{{ $up ? '+' : '' }}{{ $p['trend'] }}%</span>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center;padding:32px;color:#6f797a;">Belum ada data produk</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Section 3: Fast & Slow Moving --}}
        <div style="display:grid;grid-template-columns:1fr;gap:16px;">

            {{-- Fast Moving --}}
            <div class="ds-card flex flex-col" style="padding:0;">
                <div style="padding:20px 20px 16px;">
                    <div class="flex items-center" style="gap:8px;">
                        @include('components.lucide', ['icon' => 'trending-up', 'size' => 18, 'color' => '#05b169'])
                        <h2 style="font-size:20px;font-weight:600;color:#05b169;">Fast Moving</h2>
                        <span style="font-size:12px;color:#3f4949;">{{ $fast->count() }} produk</span>
                    </div>
                    <p style="font-size:12px;color:#3f4949;margin-top:4px;">
                        Di atas rata-rata dataset ({{ number_format($overallAvg, 2) }} unit/pelanggan)
                    </p>
                </div>
                @if($fast->count())
                    @php $fastMax = $fast->max('avg_per_buyer'); @endphp
                    @foreach($fast as $i => $p)
                    <div class="flex items-center" style="height:64px;padding:0 16px;{{ !$loop->last ? 'border-bottom:1px solid #bec8c9;' : '' }}gap:16px;">
                        <div class="flex items-center" style="gap:12px;flex:1;min-width:0;">
                            <span style="font-size:12px;font-weight:600;color:#3f4949;width:16px;text-align:right;flex-shrink:0;">{{ $i+1 }}</span>
                            <span class="flex items-center" style="gap:4px;flex-shrink:0;">
                                <span class="platform-badge shopee sm">S</span>
                                <span class="platform-badge tiktok sm">T</span>
                            </span>
                            <div style="min-width:0;line-height:1.25;overflow:hidden;">
                                <div style="font-size:14px;font-weight:500;color:#181c1d;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $p['name'] }}">{{ $p['name'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-baseline shrink-0" style="gap:4px;width:90px;justify-content:flex-end;">
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#01696f;font-size:22px;font-weight:600;">{{ number_format($p['avg_per_buyer'],1) }}</span>
                            <span style="font-size:12px;color:#3f4949;">unit</span>
                        </div>
                        <div style="width:80px;flex-shrink:0;">
                            <div style="width:100%;height:4px;background:#e6e9e9;border-radius:2px;">
                                <div style="width:{{ $fastMax > 0 ? round($p['avg_per_buyer']/$fastMax*100) : 0 }}%;height:100%;background:#01696f;border-radius:2px;"></div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div style="padding:32px;text-align:center;font-size:14px;color:#6f797a;">Tidak ada produk fast moving</div>
                @endif
                <div style="flex:1;"></div>
                <div class="flex items-center justify-center" style="height:40px;background:#f1f4f4;border-top:1px solid #bec8c9;font-size:12px;color:#3f4949;">Rekomendasikan produk ini untuk repurchase di D+35</div>
            </div>

            {{-- Slow Moving --}}
            <div class="ds-card flex flex-col" style="padding:0;">
                <div style="padding:20px 20px 16px;">
                    <div class="flex items-center" style="gap:8px;">
                        @include('components.lucide', ['icon' => 'trending-down', 'size' => 18, 'color' => '#cf202f'])
                        <h2 style="font-size:20px;font-weight:600;color:#cf202f;">Slow Moving</h2>
                        <span style="font-size:12px;color:#3f4949;">{{ $slow->count() }} produk</span>
                    </div>
                    <p style="font-size:12px;color:#3f4949;margin-top:4px;">
                        Di bawah rata-rata dataset ({{ number_format($overallAvg, 2) }} unit/pelanggan)
                    </p>
                </div>
                @if($slow->count())
                    @php $slowMax = $slow->max('avg_per_buyer'); @endphp
                    @foreach($slow as $i => $p)
                    <div class="flex items-center" style="height:64px;padding:0 16px;{{ !$loop->last ? 'border-bottom:1px solid #bec8c9;' : '' }}gap:16px;">
                        <div class="flex items-center" style="gap:12px;flex:1;min-width:0;">
                            <span style="font-size:12px;font-weight:600;color:#3f4949;width:16px;text-align:right;flex-shrink:0;">{{ $i+1 }}</span>
                            <span class="flex items-center" style="gap:4px;flex-shrink:0;">
                                <span class="platform-badge shopee sm">S</span>
                                <span class="platform-badge tiktok sm">T</span>
                            </span>
                            <div style="min-width:0;overflow:hidden;">
                                <div style="font-size:14px;font-weight:500;color:#181c1d;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $p['name'] }}">{{ $p['name'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-baseline shrink-0" style="gap:4px;width:90px;justify-content:flex-end;">
                            <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#cf202f;font-size:22px;font-weight:600;">{{ number_format($p['avg_per_buyer'],1) }}</span>
                            <span style="font-size:12px;color:#3f4949;">unit</span>
                        </div>
                        <div style="width:80px;flex-shrink:0;">
                            <div style="width:100%;height:4px;background:#ffdad6;border-radius:2px;">
                                <div style="width:{{ $slowMax > 0 ? round($p['avg_per_buyer']/$slowMax*100) : 0 }}%;height:100%;background:#cf202f;border-radius:2px;"></div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div style="padding:32px;text-align:center;font-size:14px;color:#6f797a;">Tidak ada produk slow moving</div>
                @endif
                <div style="flex:1;"></div>
                <div class="flex items-center justify-center" style="height:40px;background:#f1f4f4;border-top:1px solid #bec8c9;font-size:12px;color:#3f4949;">Pertimbangkan bundle atau promo untuk tingkatkan attach rate</div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const trendData = @json($trendData);
        const COLORS = ['#004f54','#6e3815','#7c3aed','#0891b2','#d97706','#be185d'];
        const names  = Object.keys(trendData.series);

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: names.map((name, i) => ({
                    label: name,
                    data: trendData.series[name],
                    borderColor: COLORS[i % COLORS.length],
                    borderWidth: 2,
                    tension: 0.3,
                    fill: false,
                    pointRadius: 3,
                    pointBackgroundColor: COLORS[i % COLORS.length],
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1.5,
                }))
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyleWidth: 10, font: { size: 12 }, color: '#3f4949', padding: 16 }
                    },
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${c.parsed.y} unit` } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#3f4949', font: { size: 12 } }, border: { display: false } },
                    y: { grid: { color: 'rgba(190,200,201,0.4)' }, ticks: { color: '#3f4949', font: { size: 12 } }, border: { display: false }, beginAtZero: true }
                }
            }
        });
    });
    </script>
</x-app-layout>
