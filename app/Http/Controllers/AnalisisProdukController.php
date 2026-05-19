<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalisisProdukController extends Controller
{
    public function __invoke(Request $request)
    {
        $period   = $request->input('period', '30');
        $platform = $request->input('platform', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        if ($period === 'custom' && $dateFrom && $dateTo) {
            $from = Carbon::parse($dateFrom)->startOfDay();
            $to   = Carbon::parse($dateTo)->endOfDay();
        } elseif ($period === 'all') {
            $minDate = Order::min('ordered_at');
            $from = $minDate ? Carbon::parse($minDate)->startOfDay() : now()->subDays(365)->startOfDay();
            $to   = now()->endOfDay();
        } else {
            $days = (int) $period ?: 30;
            $to   = now()->endOfDay();
            $from = now()->subDays($days)->startOfDay();
        }

        // Smart fallback: if no data in the chosen period, auto-widen to all available data
        $hasData = Order::whereBetween('ordered_at', [$from, $to])->exists();
        if (!$hasData && $period !== 'all') {
            $minDate = Order::min('ordered_at');
            $from    = $minDate ? Carbon::parse($minDate)->startOfDay() : $from;
            $to      = now()->endOfDay();
            $period  = 'all';
        }

        $query = Order::whereBetween('ordered_at', [$from, $to]);
        if ($platform !== 'all') {
            $query->where('platform', $platform);
        }

        // Top products by sold volume
        $topProducts = (clone $query)
            ->select('product_name',
                DB::raw('sum(quantity) as total_sold'),
                DB::raw('sum(total_amount) as total_revenue'),
                DB::raw('count(distinct customer_username) as unique_buyers')
            )
            ->groupBy('product_name')
            ->orderByDesc('total_sold')
            ->limit(6)
            ->get()
            ->map(function ($p) {
                $avg = $p->unique_buyers > 0 ? round($p->total_sold / $p->unique_buyers, 1) : 0;
                return [
                    'name'          => $p->product_name,
                    'total_sold'    => (int)   $p->total_sold,
                    'total_revenue' => (int)   $p->total_revenue,
                    'unique_buyers' => (int)   $p->unique_buyers,
                    'avg_per_buyer' => $avg,
                ];
            });

        // Trend data: weekly breakdown
        $weeks     = $this->buildWeeks($from, $to);
        $trendData = $this->buildTrendData($topProducts->pluck('name'), $weeks, $platform, $from, $to);

        // Relative thresholds — above/below dataset average so results always show
        $overallAvg    = round($topProducts->avg('avg_per_buyer') ?? 1.0, 2);
        $fastThreshold = $overallAvg;  // above average = fast
        $slowThreshold = $overallAvg;  // below average = slow

        $fast = $topProducts->filter(fn($p) => $p['avg_per_buyer'] > $overallAvg)->values();
        $slow = $topProducts->filter(fn($p) => $p['avg_per_buyer'] < $overallAvg)->values();

        // Compute trend (last vs first week)
        $topProductsWithTrend = $topProducts->map(function ($p) use ($trendData) {
            $series = collect($trendData['series'][$p['name']] ?? []);
            $first  = $series->first() ?? 0;
            $last   = $series->last() ?? 0;
            $trend  = $first > 0 ? round((($last - $first) / $first) * 100) : 0;
            return array_merge($p, ['trend' => $trend, 'series' => $series->values()->toArray()]);
        });

        return view('analisis-produk', compact(
            'period', 'platform', 'dateFrom', 'dateTo', 'from', 'to',
            'topProductsWithTrend', 'trendData', 'fast', 'slow',
            'fastThreshold', 'slowThreshold', 'overallAvg'
        ));
    }

    private function buildWeeks(Carbon $from, Carbon $to): array
    {
        $weeks = [];
        $cur   = $from->copy()->startOfWeek();
        while ($cur->lte($to)) {
            $weeks[] = ['label' => 'W' . $cur->weekOfMonth . ' ' . $this->idMonth($cur->month), 'start' => $cur->copy(), 'end' => $cur->copy()->endOfWeek()];
            $cur->addWeek();
        }
        return array_slice($weeks, 0, 10);
    }

    private function buildTrendData($productNames, array $weeks, string $platform, Carbon $from, Carbon $to): array
    {
        $labels = array_column($weeks, 'label');
        $series = [];

        foreach ($productNames as $name) {
            $q = Order::where('product_name', $name)->whereBetween('ordered_at', [$from, $to]);
            if ($platform !== 'all') $q->where('platform', $platform);

            $rows = $q->select(
                DB::raw('date_trunc(\'week\', ordered_at) as wk'),
                DB::raw('sum(quantity) as sold')
            )->groupBy('wk')->orderBy('wk')->get()->keyBy(fn($r) => Carbon::parse($r->wk)->format('Y-W'));

            $series[$name] = collect($weeks)->map(fn($w) => (int) ($rows[$w['start']->format('Y-W')]->sold ?? 0))->values()->toArray();
        }

        return ['labels' => $labels, 'series' => $series];
    }

    private function idMonth(int $m): string
    {
        return ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][$m] ?? '';
    }
}
